<?php

namespace App\Policies;

use App\Models\Pitch;
use App\Models\User;

class PitchPolicy
{
    public function update(User $user, Pitch $pitch): bool
    {
        return $user->can('update', $pitch->sportsCenter);
    }

    public function delete(User $user, Pitch $pitch): bool
    {
        return $this->update($user, $pitch);
    }
}
