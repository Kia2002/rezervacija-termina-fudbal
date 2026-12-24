<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    private function createReservation(): Reservation
    {
        $owner = User::factory()->create();
        $player = User::factory()->create();
        $center = $owner->sportsCenters()->create([
            'name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154',
        ]);
        $pitch = $center->pitches()->create([
            'name' => 'Teren 1', 'players_per_team' => 5, 'price_per_hour' => 4000,
        ]);

        $reservation = new Reservation([
            'starts_at' => '2027-01-10 18:00', 'ends_at' => '2027-01-10 19:00',
        ]);
        $reservation->total_price = 4000;
        $reservation->user()->associate($player);
        $reservation->pitch()->associate($pitch);
        $reservation->save();

        return $reservation;
    }

    public function test_new_records_have_default_role_and_status(): void
    {
        $reservation = $this->createReservation()->fresh();

        $this->assertSame(UserRole::Player, $reservation->user->role);
        $this->assertSame(ReservationStatus::Active, $reservation->status);
    }

    public function test_pitch_reaches_reviews_through_reservations(): void
    {
        $reservation = $this->createReservation();
        $review = $reservation->review()->create(['rating' => 5]);

        $this->assertTrue($reservation->pitch->reviews->first()->is($review));
    }

    public function test_reservation_can_have_only_one_review(): void
    {
        $reservation = $this->createReservation();
        $reservation->review()->create(['rating' => 5]);

        $this->expectException(UniqueConstraintViolationException::class);
        $reservation->review()->create(['rating' => 4]);
    }
}
