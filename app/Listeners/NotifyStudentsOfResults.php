<?php

namespace App\Listeners;

use App\Events\ResultsPublished;
use App\Notifications\ResultsPublishedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStudentsOfResults implements ShouldQueue
{
    public function handle(ResultsPublished $event): void
    {
        $event->offering->loadMissing([
            'unit',
            'semester',
            'enrollments.student.user',
        ]);

        $notification = new ResultsPublishedNotification($event->offering);

        foreach ($event->offering->enrollments as $enrollment) {
            $user = $enrollment->student?->user;
            if ($user === null) {
                continue;
            }
            $user->notify($notification);
        }
    }
}
