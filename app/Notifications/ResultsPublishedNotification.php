<?php

namespace App\Notifications;

use App\Models\UnitOffering;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResultsPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public UnitOffering $offering) {}

    public function via(object $notifiable): array
    {
        return ['mail', SmsChannel::class, 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $unit = $this->offering->unit;
        $semester = $this->offering->semester;

        return (new MailMessage)
            ->subject("Results published — {$unit->code}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your results for {$unit->code} — {$unit->name} ({$semester->name} {$semester->academic_year}) have been published by the school director.")
            ->action('View your results', url("/my/results/{$semester->id}"))
            ->line('Reach out via the complaints module if anything looks off.');
    }

    public function toSms(object $notifiable): string
    {
        $unit = $this->offering->unit;
        $semester = $this->offering->semester;

        return "SCIT RMS: Results for {$unit->code} ({$semester->name}) are published. Sign in to view.";
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'unit_code' => $this->offering->unit->code,
            'unit_name' => $this->offering->unit->name,
            'semester' => "{$this->offering->semester->name} {$this->offering->semester->academic_year}",
            'offering_id' => $this->offering->id,
            'sms_payload' => $this->toSms($notifiable),
            'email_subject' => "Results published — {$this->offering->unit->code}",
        ];
    }
}
