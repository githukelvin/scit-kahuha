<?php

namespace Tests\Feature\Director;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Result;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function director(): User
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        $u->assignRole('director');

        return $u;
    }

    /**
     * Build a submitted offering with $studentCount enrolled students,
     * each with full marks at the given $score level (0..100, distributed
     * across assessments proportionally so total ≈ $score).
     */
    private function submittedOffering(int $studentCount = 2, float $score = 60, int $creditHours = 3): UnitOffering
    {
        $lecturer = User::factory()->create();
        $lecturer->assignRole('lecturer');
        $programme = Programme::factory()->create();
        $unit = Unit::factory()->for($programme)->create(['credit_hours' => $creditHours]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'lecturer_id' => $lecturer->id,
            'status' => 'submitted',
        ]);

        $students = Student::factory()->count($studentCount)->for($programme)->create();
        foreach ($students as $s) {
            $enrollment = Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
            // Distribute the target score across the 5 assessments proportionally
            $total = 0;
            foreach (Mark::ASSESSMENTS as $type => $max) {
                $portion = min($max, round($max * $score / 100, 2));
                Mark::create([
                    'enrollment_id' => $enrollment->id,
                    'assessment_type' => $type,
                    'score' => $portion,
                    'max_score' => $max,
                    'entered_by' => $lecturer->id,
                ]);
                $total += $portion;
            }
        }

        return $offering->fresh();
    }

    public function test_director_sees_only_submitted_offerings_in_queue(): void
    {
        $this->submittedOffering();
        UnitOffering::factory()->create(['status' => 'open']);
        UnitOffering::factory()->create(['status' => 'published']);

        $this->actingAs($this->director())->get('/approvals')->assertOk();
        $this->assertSame(1, UnitOffering::where('status', 'submitted')->count());
    }

    public function test_non_director_blocked_from_approvals(): void
    {
        $student = User::factory()->create();
        $student->assignRole('student');

        $this->actingAs($student)->get('/approvals')->assertForbidden();
    }

    public function test_director_can_approve_an_offering(): void
    {
        $offering = $this->submittedOffering(studentCount: 2, score: 60, creditHours: 3);

        $this->actingAs($this->director())
            ->post("/approvals/{$offering->id}/approve")
            ->assertRedirect('/approvals');

        $offering->refresh();
        $this->assertSame('published', $offering->status);
        $this->assertNull($offering->rejection_reason);

        // 2 enrollments → 2 result rows
        $this->assertSame(2, Result::whereIn(
            'enrollment_id',
            $offering->enrollments->pluck('id'),
        )->count());

        // Each result has expected fields
        $result = Result::whereIn('enrollment_id', $offering->enrollments->pluck('id'))->first();
        $this->assertSame('B', $result->grade);  // score≈60 → B
        $this->assertEquals(9.0, (float) $result->credit_points);  // B (3.0) × 3 ch = 9.0
        $this->assertSame('published', $result->status);
        $this->assertNotNull($result->published_at);
    }

    public function test_approve_blocked_when_not_submitted(): void
    {
        $offering = UnitOffering::factory()->create(['status' => 'published']);

        $this->actingAs($this->director())
            ->post("/approvals/{$offering->id}/approve")
            ->assertForbidden();
    }

    public function test_director_can_reject_with_reason(): void
    {
        $offering = $this->submittedOffering();

        $this->actingAs($this->director())
            ->post("/approvals/{$offering->id}/reject", ['reason' => 'Missing Lab marks for 5 students.'])
            ->assertRedirect('/approvals');

        $offering->refresh();
        $this->assertSame('open', $offering->status);
        $this->assertSame('Missing Lab marks for 5 students.', $offering->rejection_reason);
    }

    public function test_reject_requires_reason(): void
    {
        $offering = $this->submittedOffering();

        $this->actingAs($this->director())
            ->post("/approvals/{$offering->id}/reject", ['reason' => ''])
            ->assertSessionHasErrors('reason');
    }

    public function test_lecturer_resubmit_clears_rejection_reason(): void
    {
        $offering = $this->submittedOffering();

        $this->actingAs($this->director())
            ->post("/approvals/{$offering->id}/reject", ['reason' => 'Try again']);

        $offering->refresh();
        $this->assertSame('Try again', $offering->rejection_reason);

        $this->actingAs($offering->lecturer)
            ->post("/teaching/{$offering->id}/submit")
            ->assertRedirect();

        $offering->refresh();
        $this->assertSame('submitted', $offering->status);
        $this->assertNull($offering->rejection_reason);
    }

    public function test_batch_approve_processes_all_submitted(): void
    {
        $o1 = $this->submittedOffering();
        $o2 = $this->submittedOffering();
        UnitOffering::factory()->create(['status' => 'open']);  // not submitted, should be skipped

        $this->actingAs($this->director())
            ->post('/approvals/batch-approve')
            ->assertRedirect('/approvals');

        $this->assertSame('published', $o1->fresh()->status);
        $this->assertSame('published', $o2->fresh()->status);
        $this->assertSame(2, UnitOffering::where('status', 'published')->count());
    }

    public function test_result_grade_at_boundary_70_is_a(): void
    {
        $offering = $this->submittedOffering(studentCount: 1, score: 70);

        $this->actingAs($this->director())->post("/approvals/{$offering->id}/approve");

        $result = Result::whereIn('enrollment_id', $offering->enrollments->pluck('id'))->first();
        $this->assertSame('A', $result->grade);
    }

    public function test_result_grade_below_40_is_f(): void
    {
        $offering = $this->submittedOffering(studentCount: 1, score: 25);

        $this->actingAs($this->director())->post("/approvals/{$offering->id}/approve");

        $result = Result::whereIn('enrollment_id', $offering->enrollments->pluck('id'))->first();
        $this->assertSame('F', $result->grade);
        $this->assertEquals(0.0, (float) $result->credit_points);
    }

    public function test_credit_points_scale_with_unit_credit_hours(): void
    {
        $offering = $this->submittedOffering(studentCount: 1, score: 50, creditHours: 4);

        $this->actingAs($this->director())->post("/approvals/{$offering->id}/approve");

        $result = Result::whereIn('enrollment_id', $offering->enrollments->pluck('id'))->first();
        $this->assertSame('C', $result->grade);
        $this->assertEquals(8.0, (float) $result->credit_points);  // C (2.0) × 4 ch = 8.0
    }
}
