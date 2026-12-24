<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function cancel(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id
            || $user->can('update', $reservation->pitch);
    }

    public function review(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id
            && $reservation->pitch->sportsCenter->owner_id !== $user->id;
    }
}
