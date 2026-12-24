<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SportsCenter;
use App\Models\User;

class SportsCenterPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Owner;
    }

    public function update(User $user, SportsCenter $center): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::Owner && $center->owner_id === $user->id;
    }

    public function delete(User $user, SportsCenter $center): bool
    {
        return $this->update($user, $center);
    }
}
