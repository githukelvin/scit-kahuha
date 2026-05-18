<?php

namespace App\Listeners;

use App\Events\ComplaintResolved;
use App\Notifications\ComplaintResolvedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyStudentOfComplaintResolution implements ShouldQueue
{
    public function handle(ComplaintResolved $event): void
    {
        $event->complaint->loadMissing([
            'student.user',
            'enrollment.unitOffering.unit',
            'lecturer',
        ]);

        $user = $event->complaint->student?->user;
        if ($user === null) {
            return;
        }

        $user->notify(new ComplaintResolvedNotification($event->complaint));
    }
}
