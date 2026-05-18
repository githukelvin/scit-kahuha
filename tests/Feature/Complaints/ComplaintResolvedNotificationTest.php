<?php

namespace Tests\Feature\Complaints;

use App\Events\ComplaintResolved;
use App\Listeners\NotifyStudentOfComplaintResolution;
use App\Models\Complaint;
use App\Models\Student;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\ComplaintResolvedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ComplaintResolvedNotificationTest extends TestCase
{
    use ComplaintsTestHelpers, RefreshDatabase;

    private function complaintForResolution(): Complaint
    {
        $offering = $this->publishedOffering(1);
        $enr = $offering->enrollments->first();

        return Complaint::factory()->resolved()->create([
            'student_id' => $enr->student_id,
            'enrollment_id' => $enr->id,
            'lecturer_id' => $offering->lecturer_id,
        ]);
    }

    public function test_resolve_dispatches_complaint_resolved_event(): void
    {
        Event::fake([ComplaintResolved::class]);

        $offering = $this->publishedOffering(1);
        $enr = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enr->student_id,
            'enrollment_id' => $enr->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'Reviewed the script — score is consistent with the rubric.',
            ]);

        Event::assertDispatched(ComplaintResolved::class);
    }

    public function test_via_includes_mail_sms_database(): void
    {
        $complaint = $this->complaintForResolution();
        $notification = new ComplaintResolvedNotification($complaint);

        $this->assertSame(['mail', SmsChannel::class, 'database'], $notification->via($complaint->student->user));
    }

    public function test_to_sms_includes_unit_code_and_status_under_160_chars(): void
    {
        $complaint = $this->complaintForResolution();
        $sms = (new ComplaintResolvedNotification($complaint))->toSms($complaint->student->user);

        $this->assertStringContainsString($complaint->enrollment->unitOffering->unit->code, $sms);
        $this->assertStringContainsString($complaint->status, $sms);
        $this->assertLessThanOrEqual(160, strlen($sms));
    }

    public function test_to_mail_subject_includes_unit_code(): void
    {
        $complaint = $this->complaintForResolution();
        $mail = (new ComplaintResolvedNotification($complaint))->toMail($complaint->student->user);

        $this->assertStringContainsString($complaint->enrollment->unitOffering->unit->code, $mail->subject);
    }

    public function test_end_to_end_resolve_creates_database_notification_row(): void
    {
        config(['queue.default' => 'sync', 'mail.default' => 'log']);

        $offering = $this->publishedOffering(1);
        $enr = $offering->enrollments->first();
        $complaint = Complaint::factory()->create([
            'student_id' => $enr->student_id,
            'enrollment_id' => $enr->id,
            'lecturer_id' => $offering->lecturer_id,
            'status' => Complaint::STATUS_OPEN,
        ]);
        $lecturer = User::find($offering->lecturer_id);

        DB::table('notifications')->truncate();

        $this->actingAs($lecturer)
            ->patch('/teaching/complaints/'.$complaint->id, [
                'status' => Complaint::STATUS_RESOLVED,
                'resolution' => 'Reviewed and confirmed the score reflects submitted work.',
            ])
            ->assertRedirect();

        $this->assertSame(1, DB::table('notifications')->count());
    }

    public function test_listener_is_registered_exactly_once(): void
    {
        // Regression for Sprint 5 double-fire: auto-discovery + explicit
        // Event::listen used to register the listener twice.
        $listeners = Event::getListeners(ComplaintResolved::class);
        $this->assertCount(1, $listeners, 'ComplaintResolved should have exactly one listener registered (auto-discovery).');
    }

    public function test_handle_short_circuits_when_student_relation_missing(): void
    {
        $complaint = $this->complaintForResolution();
        // Hard-delete the student row to simulate a broken relationship.
        Student::query()->where('id', $complaint->student_id)->delete();

        (new NotifyStudentOfComplaintResolution)->handle(new ComplaintResolved($complaint));

        $this->assertSame(0, DB::table('notifications')->count());
    }
}
