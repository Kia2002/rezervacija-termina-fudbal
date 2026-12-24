<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->createUser('Admin', 'admin@example.com', UserRole::Admin);
        $this->createUser('Vlasnik', 'vlasnik@example.com', UserRole::Owner);
        $this->createUser('Igrač', 'igrac@example.com', UserRole::Player);
    }

    private function createUser(string $name, string $email, UserRole $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => 'lozinka123']);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
