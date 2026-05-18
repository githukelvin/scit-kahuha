<?php

namespace App\Notifications\Channels;

use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsResult;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private readonly SmsManager $sms) {}

    /**
     * Send the given notification via SMS.
     * Returns null if the notifiable lacks a phone or the notification doesn't define toSms().
     */
    public function send(object $notifiable, Notification $notification): ?SmsResult
    {
        $to = $notifiable->routeNotificationFor('sms', $notification);

        if (! $to || ! method_exists($notification, 'toSms')) {
            return null;
        }

        return $this->sms->send($to, $notification->toSms($notifiable));
    }
}
