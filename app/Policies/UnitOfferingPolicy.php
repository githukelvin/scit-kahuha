<?php

namespace App\Policies;

use App\Models\UnitOffering;
use App\Models\User;

class UnitOfferingPolicy
{
    /** Lecturer who owns the offering can view it (regardless of status). */
    public function view(User $user, UnitOffering $offering): bool
    {
        return $user->id === $offering->lecturer_id;
    }

    /** Lecturer can mutate marks only while the offering is open. */
    public function actOn(User $user, UnitOffering $offering): bool
    {
        return $user->id === $offering->lecturer_id && $offering->isOpen();
    }

    /** Director can approve a submitted offering. */
    public function approve(User $user, UnitOffering $offering): bool
    {
        return $user->hasRole('director') && $offering->isSubmitted();
    }

    /** Director can reject a submitted offering. */
    public function reject(User $user, UnitOffering $offering): bool
    {
        return $user->hasRole('director') && $offering->isSubmitted();
    }
}
