<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Player;
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id
            || $user->can('update', $reservation->pitch);
    }
}
