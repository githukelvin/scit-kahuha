<?php

namespace Tests\Feature\Complaints;

use App\Events\ComplaintResolved;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LecturerComplaintsTest extends TestCase
{
    use ComplaintsTestHelpers, RefreshDatabase;

    public function test_lecturer_sees_only_complaints_on_their_offerings(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
        ]);

        $otherOffering = $this->publishedOffering(1);
        $otherEnr = $otherOffering->enrollments->first();
        Complaint::factory()->create([
            'student_id' => $otherEnr->student_id,
            'enrollment_id' => $otherEnr->id,
            'lecturer_id' => $otherOffering->lecturer_id,
        ]);

        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->get('/teaching/complaints')
            ->assertOk()
            ->assertInertia(fn ($p) => $p->has('complaints', 1));
    }

    public function test_show_auto_transitions_open_to_in_review(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->get('/teaching/complaints/'.$complaint->id)
            ->assertOk();

        $this->assertSame(Complaint::STATUS_IN_REVIEW, $complaint->fresh()->status);
    }

    public function test_lecturer_can_resolve_with_text_response(): void
    {
        Event::fake([ComplaintResolved::class]);

        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_IN_REVIEW,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'I re-reviewed the script — the score reflects the work submitted.',
            ])
            ->assertRedirect('/teaching/complaints');

        $fresh = $complaint->fresh();
        $this->assertSame(Complaint::STATUS_RESOLVED, $fresh->status);
        $this->assertNotNull($fresh->resolution);
        $this->assertNotNull($fresh->resolved_at);

        Event::assertDispatched(ComplaintResolved::class, fn ($e) => $e->complaint->id === $complaint->id);
    }

    public function test_lecturer_can_reject_a_complaint(): void
    {
        Event::fake([ComplaintResolved::class]);
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_REJECTED,
                'resolution' => 'After review, the marks are consistent with the rubric.',
            ])
            ->assertRedirect('/teaching/complaints');

        $this->assertSame(Complaint::STATUS_REJECTED, $complaint->fresh()->status);
        Event::assertDispatched(ComplaintResolved::class);
    }

    public function test_resolved_complaint_cannot_be_re_resolved(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->resolved()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'Trying to re-resolve a closed complaint.',
            ])
            ->assertForbidden();
    }

    public function test_resolution_requires_min_10_chars(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'too short',
            ])
            ->assertSessionHasErrors('resolution');
    }

    public function test_other_lecturer_cannot_resolve(): void
    {
        $offering = $this->publishedOffering(1);
        $enrollment = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enrollment->student_id,
            'enrollment_id' => $enrollment->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $otherLecturer = $this->userWithRole('lecturer');

        $this->actingAs($otherLecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'Foreign lecturer trying to resolve.',
            ])
            ->assertForbidden();
    }
}
