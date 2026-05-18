<?php

namespace Tests\Feature\Student;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use App\Services\ResultComputer;
use App\Services\StudentTranscript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResultsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function studentUser(?Student $student = null): User
    {
        $user = $student?->user ?? User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('student');

        return $user;
    }

    /**
     * Create one fully-published offering with $student enrolled at a target score.
     * Returns [Student, Semester].
     */
    private function publishedEnrollment(float $score = 60, int $creditHours = 3, ?Programme $programme = null, ?Semester $semester = null): array
    {
        $programme ??= Programme::factory()->create();
        $semester ??= Semester::factory()->create();

        $student = Student::factory()->for($programme)->create();
        $student->user->assignRole('student');

        $lecturer = User::factory()->create();
        $lecturer->assignRole('lecturer');

        $unit = Unit::factory()->for($programme)->create(['credit_hours' => $creditHours]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'semester_id' => $semester->id,
            'lecturer_id' => $lecturer->id,
            'status' => 'submitted',
        ]);

        $enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'unit_offering_id' => $offering->id,
        ]);
        foreach (Mark::ASSESSMENTS as $type => $max) {
            Mark::create([
                'enrollment_id' => $enrollment->id,
                'assessment_type' => $type,
                'score' => min($max, round($max * $score / 100, 2)),
                'max_score' => $max,
                'entered_by' => $lecturer->id,
            ]);
        }
        (new ResultComputer)->publish($offering->fresh());

        return [$student->fresh(), $semester];
    }

    public function test_student_sees_their_own_results(): void
    {
        [$student, $semester] = $this->publishedEnrollment(60);

        $this->actingAs($student->user)
            ->get('/my/results')
            ->assertOk();
    }

    public function test_student_cannot_see_semester_they_are_not_enrolled_in(): void
    {
        [$student] = $this->publishedEnrollment(60);
        $unrelated = Semester::factory()->create();

        $this->actingAs($student->user)
            ->get("/my/results/{$unrelated->id}")
            ->assertNotFound();
    }

    public function test_non_student_blocked(): void
    {
        foreach (['director', 'lecturer', 'admin'] as $role) {
            $user = User::factory()->create(['email_verified_at' => now()]);
            $user->assignRole($role);
            $this->actingAs($user)->get('/my/results')->assertForbidden();
        }
    }

    public function test_only_published_results_have_grades_pending_otherwise(): void
    {
        $programme = Programme::factory()->create();
        $semester = Semester::factory()->create();

        $student = Student::factory()->for($programme)->create();
        $student->user->assignRole('student');

        // Offering 1 — published (with a Result)
        $unit1 = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $off1 = UnitOffering::factory()->create([
            'unit_id' => $unit1->id, 'semester_id' => $semester->id, 'status' => 'published',
        ]);
        $enr1 = Enrollment::factory()->create([
            'student_id' => $student->id, 'unit_offering_id' => $off1->id,
        ]);
        Result::factory()->create([
            'enrollment_id' => $enr1->id, 'total_score' => 75, 'grade' => 'A',
            'credit_points' => 12, 'status' => 'published',
        ]);

        // Offering 2 — submitted, no Result yet
        $unit2 = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $off2 = UnitOffering::factory()->create([
            'unit_id' => $unit2->id, 'semester_id' => $semester->id, 'status' => 'submitted',
        ]);
        Enrollment::factory()->create([
            'student_id' => $student->id, 'unit_offering_id' => $off2->id,
        ]);

        $response = $this->actingAs($student->user)->get("/my/results/{$semester->id}");
        $response->assertOk();

        $rows = $response->viewData('page')['props']['rows'];
        $byCode = collect($rows)->keyBy('unit_code');

        $this->assertFalse($byCode[$unit1->code]['pending']);
        $this->assertSame('A', $byCode[$unit1->code]['grade']);

        $this->assertTrue($byCode[$unit2->code]['pending']);
        $this->assertNull($byCode[$unit2->code]['grade']);
    }

    public function test_gpa_uses_only_published_rows(): void
    {
        // 2 published units, both grade B (3.0), one 3CH one 4CH:
        //   total CH = 7, total CP = 9 + 12 = 21
        //   GPA = 21 / 7 = 3.00
        $programme = Programme::factory()->create();
        $semester = Semester::factory()->create();
        $student = Student::factory()->for($programme)->create();
        $student->user->assignRole('student');

        foreach ([3, 4] as $ch) {
            $unit = Unit::factory()->for($programme)->create(['credit_hours' => $ch]);
            $off = UnitOffering::factory()->create([
                'unit_id' => $unit->id, 'semester_id' => $semester->id, 'status' => 'published',
            ]);
            $enr = Enrollment::factory()->create([
                'student_id' => $student->id, 'unit_offering_id' => $off->id,
            ]);
            Result::factory()->create([
                'enrollment_id' => $enr->id,
                'total_score' => 65, 'grade' => 'B', 'credit_points' => 3.0 * $ch,
                'status' => 'published',
            ]);
        }

        $response = $this->actingAs($student->user)->get("/my/results/{$semester->id}");
        $totals = $response->viewData('page')['props']['totals'];

        $this->assertSame(7, $totals['credit_hours']);
        $this->assertEqualsWithDelta(21.0, $totals['credit_points'], 0.01);
        $this->assertEqualsWithDelta(3.0, $totals['gpa'], 0.01);
        $this->assertSame('Upper Second', $totals['classification']);
    }

    public function test_classification_thresholds(): void
    {
        $service = new StudentTranscript;
        $this->assertSame('First Class', $service->classify(3.5));
        $this->assertSame('First Class', $service->classify(3.99));
        $this->assertSame('Upper Second', $service->classify(2.5));
        $this->assertSame('Upper Second', $service->classify(3.49));
        $this->assertSame('Lower Second', $service->classify(1.5));
        $this->assertSame('Pass', $service->classify(1.0));
        $this->assertSame('Pass', $service->classify(1.49));
        $this->assertSame('Fail', $service->classify(0.99));
        $this->assertSame('Fail', $service->classify(0.0));
        $this->assertNull($service->classify(null));
    }

    public function test_cumulative_gpa_aggregates_across_semesters(): void
    {
        $programme = Programme::factory()->create();
        $sem1 = Semester::factory()->create();
        $sem2 = Semester::factory()->create();
        $student = Student::factory()->for($programme)->create();
        $student->user->assignRole('student');

        // Sem1: 1 unit, 3CH, grade A = 12 CP
        // Sem2: 1 unit, 4CH, grade C = 8 CP
        //   Cumulative GPA = (12+8) / (3+4) = 20/7 ≈ 2.86
        foreach ([[$sem1, 3, 'A', 12.0], [$sem2, 4, 'C', 8.0]] as [$sem, $ch, $g, $cp]) {
            $unit = Unit::factory()->for($programme)->create(['credit_hours' => $ch]);
            $off = UnitOffering::factory()->create([
                'unit_id' => $unit->id, 'semester_id' => $sem->id, 'status' => 'published',
            ]);
            $enr = Enrollment::factory()->create([
                'student_id' => $student->id, 'unit_offering_id' => $off->id,
            ]);
            Result::factory()->create([
                'enrollment_id' => $enr->id, 'total_score' => 70,
                'grade' => $g, 'credit_points' => $cp, 'status' => 'published',
            ]);
        }

        $response = $this->actingAs($student->user)->get('/my/results');
        $cum = $response->viewData('page')['props']['cumulative_gpa'];
        $this->assertEqualsWithDelta(2.86, (float) $cum, 0.01);
    }

    public function test_pdf_download_returns_pdf_content(): void
    {
        [$student, $semester] = $this->publishedEnrollment(75);

        $response = $this->actingAs($student->user)
            ->get("/my/results/{$semester->id}/pdf");

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_pdf_for_other_students_semester_is_404(): void
    {
        [$student] = $this->publishedEnrollment(75);
        $unrelated = Semester::factory()->create();

        $this->actingAs($student->user)
            ->get("/my/results/{$unrelated->id}/pdf")
            ->assertNotFound();
    }

    public function test_no_enrollments_renders_empty_state_without_crashing(): void
    {
        $student = Student::factory()->create();
        $student->user->assignRole('student');

        $response = $this->actingAs($student->user)->get('/my/results');
        $response->assertOk();

        $props = $response->viewData('page')['props'];
        $this->assertNull($props['current_semester']);
        $this->assertEmpty($props['rows']);
    }
}
