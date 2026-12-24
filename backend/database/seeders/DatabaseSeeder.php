<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->createUser('Admin', 'admin@example.com', UserRole::Admin);
        $owner = $this->createUser('Vlasnik', 'vlasnik@example.com', UserRole::Owner);
        $player = $this->createUser('Igrač', 'igrac@example.com', UserRole::Player);

        $arena = $owner->sportsCenters()->firstOrCreate(
            ['name' => 'Arena Voždovac'],
            ['city' => 'Beograd', 'address' => 'Jove Ilića 154', 'description' => 'Tereni sa veštačkom travom i svlačionicama.'],
        );
        $pitch = $arena->pitches()->firstOrCreate(['name' => 'Teren 1'], ['players_per_team' => 5, 'is_indoor' => false, 'price_per_hour' => 4000]);
        $arena->pitches()->firstOrCreate(['name' => 'Balon'], ['players_per_team' => 6, 'is_indoor' => true, 'price_per_hour' => 5500]);

        $gol = $owner->sportsCenters()->firstOrCreate(
            ['name' => 'Sportski centar Gol'],
            ['city' => 'Novi Sad', 'address' => 'Bulevar oslobođenja 10', 'description' => 'Teren za mali fudbal u centru grada.'],
        );
        $gol->pitches()->firstOrCreate(['name' => 'Glavni teren'], ['players_per_team' => 5, 'is_indoor' => false, 'price_per_hour' => 3500]);

        if ($player->reservations()->doesntExist()) {
            $this->createFinishedReservation($player, $pitch, 3)
                ->review()->create(['rating' => 5, 'comment' => 'Odlična podloga i dobro osvetljenje.']);
            $this->createFinishedReservation($player, $pitch, 2);
        }
    }

    private function createFinishedReservation(User $user, Pitch $pitch, int $daysAgo): Reservation
    {
        $start = today()->subDays($daysAgo)->setHour(18);

        $reservation = new Reservation(['starts_at' => $start, 'ends_at' => $start->copy()->addHour()]);
        $reservation->status = ReservationStatus::Finished;
        $reservation->total_price = $pitch->price_per_hour;
        $reservation->created_at = $start->copy()->subDays(2);
        $reservation->pitch()->associate($pitch);
        $reservation->user()->associate($user);
        $reservation->save();

        return $reservation;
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
