<?php

namespace App\Notifications;

use App\Models\Complaint;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class ComplaintResolvedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Complaint $complaint) {}

    public function via(object $notifiable): array
    {
        return ['mail', SmsChannel::class, 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $unit = $this->complaint->enrollment->unitOffering->unit;
        $status = $this->complaint->status;

        return (new MailMessage)
            ->subject("Complaint update — {$unit->code}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your complaint regarding {$unit->code} — {$unit->name} has been **{$status}** by {$this->complaint->lecturer->name}.")
            ->line('Lecturer response:')
            ->line($this->complaint->resolution ?? '—')
            ->action('View complaint', url('/my/complaints'))
            ->line('If you have further concerns, contact the school director.');
    }

    public function toSms(object $notifiable): string
    {
        $unit = $this->complaint->enrollment->unitOffering->unit;

        return "SCIT RMS: Your complaint on {$unit->code} has been {$this->complaint->status}. Sign in to view the response.";
    }

    public function toDatabase(object $notifiable): array
    {
        $unit = $this->complaint->enrollment->unitOffering->unit;

        return [
            'complaint_id' => $this->complaint->id,
            'unit_code' => $unit->code,
            'status' => $this->complaint->status,
            'resolution_preview' => Str::limit((string) $this->complaint->resolution, 140),
            'resolver_name' => $this->complaint->lecturer?->name,
            'sms_payload' => $this->toSms($notifiable),
            'email_subject' => "Complaint update — {$unit->code}",
        ];
    }
}
