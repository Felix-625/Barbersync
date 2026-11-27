<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff, UserRole::Barber);
    }

    /**
     * Only the desk may add walk-ins; barbers work from their column.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Staff);
    }

    public function updateStatus(User $user, Appointment $appointment): bool
    {
        if ($user->hasRole(UserRole::Admin, UserRole::Staff)) {
            return true;
        }

        return $user->isBarber()
            && $user->barber !== null
            && $appointment->barber_id === $user->barber->id;
    }

    /**
     * A customer may only cancel their own booking from the website.
     */
    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->isCustomer()
            && $appointment->customer_id !== null
            && $appointment->customer_id === $user->id;
    }
}
