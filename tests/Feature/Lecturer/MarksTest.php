<?php

namespace Tests\Feature\Lecturer;

use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function lecturer(): User
    {
        $u = User::factory()->create(['email_verified_at' => now()]);
        $u->assignRole('lecturer');

        return $u;
    }

    /** Build an offering owned by $lecturer with $studentCount enrolled students. */
    private function offering(User $lecturer, int $studentCount = 3, string $status = 'open'): UnitOffering
    {
        $programme = Programme::factory()->create();
        $unit = Unit::factory()->for($programme)->create();
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'lecturer_id' => $lecturer->id,
            'status' => $status,
        ]);
        $students = Student::factory()->count($studentCount)->for($programme)->create();
        foreach ($students as $s) {
            Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
        }

        return $offering;
    }

    public function test_lecturer_sees_only_own_offerings(): void
    {
        $me = $this->lecturer();
        $other = $this->lecturer();
        $this->offering($me);
        $this->offering($other);

        $response = $this->actingAs($me)->get('/teaching');
        $response->assertOk();

        $offerings = $response->viewData('page')['props']['offerings'];
        $this->assertCount(1, $offerings);
    }

    public function test_lecturer_cannot_view_another_lecturers_marks(): void
    {
        $me = $this->lecturer();
        $other = $this->lecturer();
        $offering = $this->offering($other);

        $this->actingAs($me)->get("/teaching/{$offering->id}/marks")->assertForbidden();
    }

    public function test_non_lecturer_blocked_from_teaching(): void
    {
        $student = User::factory()->create(['email_verified_at' => now()]);
        $student->assignRole('student');

        $this->actingAs($student)->get('/teaching')->assertForbidden();
    }

    public function test_lecturer_saves_marks_drafts(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 2);
        $enrollment = $offering->enrollments->first();

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks", [
                'marks' => [
                    ['enrollment_id' => $enrollment->id, 'assessment_type' => 'cat1', 'score' => 8.5],
                    ['enrollment_id' => $enrollment->id, 'assessment_type' => 'exam', 'score' => 60],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('marks', [
            'enrollment_id' => $enrollment->id,
            'assessment_type' => 'cat1',
            'score' => 8.5,
        ]);
        $this->assertDatabaseHas('marks', [
            'enrollment_id' => $enrollment->id,
            'assessment_type' => 'exam',
            'score' => 60,
        ]);
    }

    public function test_score_exceeding_max_is_rejected(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1);
        $enrollment = $offering->enrollments->first();

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks", [
                'marks' => [
                    ['enrollment_id' => $enrollment->id, 'assessment_type' => 'cat1', 'score' => 11],
                ],
            ])
            ->assertSessionHasErrors('marks.0.score');
    }

    public function test_marks_locked_when_submitted(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1, status: 'submitted');
        $enrollment = $offering->enrollments->first();

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks", [
                'marks' => [
                    ['enrollment_id' => $enrollment->id, 'assessment_type' => 'cat1', 'score' => 5],
                ],
            ])
            ->assertForbidden();
    }

    public function test_csv_import_creates_marks_keyed_by_reg_no(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 2);
        $regNos = $offering->enrollments->map(fn ($e) => $e->student->reg_no)->all();

        $csv = "reg_no,cat1,cat2,assignment,lab,exam\n"
            ."{$regNos[0]},8,7.5,4,5,60\n"
            ."{$regNos[1]},6,6,3,4,55\n";

        $file = UploadedFile::fake()->createWithContent('marks.csv', $csv);

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks/import", ['file' => $file])
            ->assertRedirect();

        $this->assertSame(10, Mark::count()); // 2 students × 5 assessments
    }

    public function test_csv_import_collects_per_row_errors(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1);
        $goodReg = $offering->enrollments->first()->student->reg_no;

        $csv = "reg_no,cat1,cat2,assignment,lab,exam\n"
            ."{$goodReg},8,7,4,5,60\n"
            ."SCIE/99999P/2024,5,5,5,5,50\n"; // unknown student

        $file = UploadedFile::fake()->createWithContent('marks.csv', $csv);

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks/import", ['file' => $file])
            ->assertRedirect();

        // good row imported (5 marks), bad row skipped
        $this->assertSame(5, Mark::count());
    }

    public function test_submit_transitions_status_to_submitted(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1);

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/submit")
            ->assertRedirect();

        $this->assertSame('submitted', $offering->fresh()->status);
    }

    public function test_submit_blocked_when_already_submitted(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1, status: 'submitted');

        $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/submit")
            ->assertForbidden();
    }

    public function test_lecturer_can_view_own_marks_page_renders(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 2);

        $this->actingAs($lecturer)
            ->get("/teaching/{$offering->id}/marks")
            ->assertOk();
    }

    public function test_submitted_marks_page_still_renders_for_owner(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 2, status: 'submitted');

        // Read access is still allowed (view), even though edits are blocked
        $this->actingAs($lecturer)
            ->get("/teaching/{$offering->id}/marks")
            ->assertOk();
    }

    public function test_import_handles_corrupt_file_with_friendly_toast(): void
    {
        $lecturer = $this->lecturer();
        $offering = $this->offering($lecturer, 1);

        // Plain text that looks nothing like CSV/XLSX
        $file = UploadedFile::fake()->createWithContent('garbage.csv', "\x00\x01\x02 not a csv \xFF\xFE\n");

        $response = $this->actingAs($lecturer)
            ->post("/teaching/{$offering->id}/marks/import", ['file' => $file]);

        $response->assertRedirect();
        // Should not have 500-ed; should have flashed a toast (success or error type)
        $toast = $response->getSession()->get('toast');
        $this->assertIsArray($toast);
        $this->assertContains($toast['type'], ['error', 'warning', 'success']);
    }
}
