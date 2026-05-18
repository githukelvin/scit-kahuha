<?php

namespace Tests\Feature\Notifications;

use App\Events\ResultsPublished;
use App\Listeners\NotifyStudentsOfResults;
use App\Models\Enrollment;
use App\Models\Mark;
use App\Models\Programme;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Unit;
use App\Models\UnitOffering;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\ResultsPublishedNotification;
use App\Services\ResultComputer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResultsPublishedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'lecturer', 'director', 'student'] as $r) {
            Role::firstOrCreate(['name' => $r]);
        }
    }

    private function submittedOffering(int $studentCount = 2, ?Programme $programme = null, ?Semester $semester = null): UnitOffering
    {
        $programme ??= Programme::factory()->create();
        $semester ??= Semester::factory()->create();
        $lecturer = User::factory()->create();
        $lecturer->assignRole('lecturer');
        $unit = Unit::factory()->for($programme)->create(['credit_hours' => 3]);
        $offering = UnitOffering::factory()->create([
            'unit_id' => $unit->id,
            'semester_id' => $semester->id,
            'lecturer_id' => $lecturer->id,
            'status' => 'submitted',
        ]);
        foreach (Student::factory()->count($studentCount)->for($programme)->create() as $s) {
            $s->user->assignRole('student');
            $s->user->update(['phone' => '+25470012345'.$s->id]);
            $enr = Enrollment::factory()->create([
                'student_id' => $s->id,
                'unit_offering_id' => $offering->id,
            ]);
            foreach (Mark::ASSESSMENTS as $type => $max) {
                Mark::create([
                    'enrollment_id' => $enr->id,
                    'assessment_type' => $type,
                    'score' => min($max, round($max * 0.7, 2)),
                    'max_score' => $max,
                ]);
            }
        }

        return $offering->fresh();
    }

    public function test_publish_dispatches_results_published_event(): void
    {
        Event::fake();
        $offering = $this->submittedOffering(2);

        (new ResultComputer)->publish($offering);

        Event::assertDispatched(ResultsPublished::class, fn ($e) => $e->offering->id === $offering->id);
    }

    public function test_listener_queues_one_notification_per_enrolled_student(): void
    {
        Notification::fake();
        $offering = $this->submittedOffering(3);

        (new NotifyStudentsOfResults)->handle(new ResultsPublished($offering));

        Notification::assertCount(3);
    }

    public function test_mail_notification_renders_with_unit_and_semester(): void
    {
        Notification::fake();
        $offering = $this->submittedOffering(1);

        (new NotifyStudentsOfResults)->handle(new ResultsPublished($offering));

        $student = $offering->enrollments->first()->student;
        Notification::assertSentTo($student->user, ResultsPublishedNotification::class, function ($notification) use ($offering, $student) {
            $mail = $notification->toMail($student->user);

            return str_contains($mail->subject, $offering->unit->code);
        });
    }

    public function test_sms_text_includes_unit_code_and_semester(): void
    {
        $offering = $this->submittedOffering(1);
        $notification = new ResultsPublishedNotification($offering);
        $student = $offering->enrollments->first()->student;

        $sms = $notification->toSms($student->user);

        $this->assertStringContainsString($offering->unit->code, $sms);
        $this->assertStringContainsString($offering->semester->name, $sms);
        $this->assertLessThanOrEqual(160, strlen($sms));
    }

    public function test_database_notification_payload_includes_unit_data(): void
    {
        $offering = $this->submittedOffering(1);
        $notification = new ResultsPublishedNotification($offering);
        $student = $offering->enrollments->first()->student;

        $payload = $notification->toDatabase($student->user);

        $this->assertSame($offering->unit->code, $payload['unit_code']);
        $this->assertArrayHasKey('sms_payload', $payload);
        $this->assertArrayHasKey('email_subject', $payload);
    }

    public function test_sms_channel_returns_null_when_notifiable_has_no_phone(): void
    {
        $offering = $this->submittedOffering(1);
        $student = $offering->enrollments->first()->student;
        $student->user->update(['phone' => null]);

        $channel = app(SmsChannel::class);
        $result = $channel->send($student->user->fresh(), new ResultsPublishedNotification($offering));

        $this->assertNull($result);
    }

    public function test_log_sms_driver_successfully_handles_send(): void
    {
        $offering = $this->submittedOffering(1);
        $student = $offering->enrollments->first()->student;
        $user = $student->user->fresh();

        $channel = app(SmsChannel::class);
        $result = $channel->send($user, new ResultsPublishedNotification($offering));

        $this->assertNotNull($result);
        $this->assertTrue($result->ok);
        $this->assertStringStartsWith('log-', $result->providerId);
    }

    public function test_compute_does_not_dispatch_event(): void
    {
        Event::fake();
        $offering = $this->submittedOffering(1);

        (new ResultComputer)->compute($offering);

        Event::assertNotDispatched(ResultsPublished::class);
    }

    public function test_admin_can_view_notifications_index(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        $this->actingAs($admin)->get('/admin/notifications')->assertOk();
    }

    public function test_non_admin_blocked_from_notifications_index(): void
    {
        $student = User::factory()->create(['email_verified_at' => now()]);
        $student->assignRole('student');

        $this->actingAs($student)->get('/admin/notifications')->assertForbidden();
    }

    public function test_dispatched_event_creates_exactly_one_notification_per_enrollment(): void
    {
        // Regression: listener must not be double-registered (auto-discovery
        // + explicit Event::listen used to double-fire). Don't fake the
        // event — let it flow through the real dispatcher with sync queue.
        config(['queue.default' => 'sync', 'mail.default' => 'log']);
        $offering = $this->submittedOffering(4);
        (new ResultComputer)->publish($offering);

        $this->assertSame(4, \DB::table('notifications')->count());
    }
}
