<?php

namespace Tests\Feature\Complaints;

use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentComplaintsTest extends TestCase
{
    use ComplaintsTestHelpers, RefreshDatabase;

    public function test_student_can_view_their_own_complaints(): void
    {
        $offering = $this->publishedOffering(2);
        $enrollment = $offering->enrollments->first();
        $student = $enrollment->student;

        Complaint::factory()->create([
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
        ]);

        $this->actingAs($student->user)
            ->get('/my/complaints')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->has('complaints', 1));
    }

    public function test_create_form_lists_only_eligible_enrollments(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $student = $enrollment->student;

        $this->actingAs($student->user)
            ->get('/my/complaints/create')
            ->assertOk()
            ->assertInertia(fn ($p) => $p
                ->has('eligible_enrollments', 1)
                ->where('eligible_enrollments.0.id', $enrollment->id)
            );

        Complaint::factory()->create([
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);

        $this->actingAs($student->user)
            ->get('/my/complaints/create')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->has('eligible_enrollments', 0));
    }

    public function test_student_can_file_a_complaint_on_a_published_enrollment(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $student = $enrollment->student;

        $this->actingAs($student->user)
            ->post('/my/complaints', [
                'enrollment_id' => $enrollment->id,
                'subject' => 'My CAT 1 score is too low',
                'description' => 'I believe my CAT 1 was recorded incorrectly — please re-check the script.',
            ])
            ->assertRedirect('/my/complaints')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('complaints', [
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
    }

    public function test_cannot_file_on_unpublished_enrollment(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $offering->update(['status' => 'open']);

        $this->actingAs($enrollment->student->user)
            ->post('/my/complaints', [
                'enrollment_id' => $enrollment->id,
                'subject' => 'Trying to complain too early',
                'description' => 'This should be blocked because the offering isn\'t published.',
            ])
            ->assertSessionHasErrors('enrollment_id');
    }

    public function test_cannot_file_duplicate_active_complaint(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $student = $enrollment->student;

        Complaint::factory()->create([
            'student_id' => $student->id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);

        $this->actingAs($student->user)
            ->post('/my/complaints', [
                'enrollment_id' => $enrollment->id,
                'subject' => 'Duplicate complaint',
                'description' => 'Trying to file again on the same enrollment.',
            ])
            ->assertSessionHasErrors('enrollment_id');
    }

    public function test_cannot_file_on_another_students_enrollment(): void
    {
        $offering = $this->publishedOffering(2);
        $own = $offering->enrollments[0];
        $other = $offering->enrollments[1];

        $this->actingAs($own->student->user)
            ->post('/my/complaints', [
                'enrollment_id' => $other->id,
                'subject' => 'Wrong enrollment id',
                'description' => 'This belongs to another student and should fail.',
            ])
            ->assertSessionHasErrors('enrollment_id');
    }

    public function test_non_student_cannot_access_my_complaints(): void
    {
        $lecturer = $this->userWithRole('lecturer');

        $this->actingAs($lecturer)->get('/my/complaints')->assertForbidden();
    }
}
