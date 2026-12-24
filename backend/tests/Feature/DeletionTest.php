<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\SportsCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $player;

    private SportsCenter $center;

    private Pitch $pitch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 12:00');

        $this->owner = $this->createUser(UserRole::Owner);
        $this->player = $this->createUser(UserRole::Player);
        $this->center = $this->owner->sportsCenters()
            ->create(['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154']);
        $this->pitch = $this->center->pitches()
            ->create(['name' => 'Teren 1', 'players_per_team' => 5, 'price_per_hour' => 4000]);
    }

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createReservation(string $startsAt, string $endsAt, ReservationStatus $status): void
    {
        $reservation = new Reservation(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
        $reservation->status = $status;
        $reservation->total_price = 4000;
        $reservation->pitch()->associate($this->pitch);
        $reservation->user()->associate($this->player);
        $reservation->save();
    }

    public function test_center_with_only_past_and_cancelled_reservations_is_deleted_and_history_stays(): void
    {
        $this->createReservation('2027-01-05 18:00', '2027-01-05 19:00', ReservationStatus::Finished);
        $this->createReservation('2027-01-15 18:00', '2027-01-15 19:00', ReservationStatus::Cancelled);

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/sports-centers/{$this->center->id}")->assertOk();

        $this->assertSoftDeleted($this->center);
        $this->assertSoftDeleted($this->pitch);
        $this->getJson('/api/sports-centers')->assertJsonCount(0, 'data');
        $this->getJson("/api/sports-centers/{$this->center->id}")->assertNotFound();
        $this->getJson("/api/pitches/{$this->pitch->id}")->assertNotFound();
        $this->getJson('/api/reservations')->assertJsonCount(2, 'data');

        Sanctum::actingAs($this->player);
        $this->getJson('/api/reservations')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.pitch.name', 'Teren 1')
            ->assertJsonPath('data.0.pitch.sports_center.name', 'Arena');
        $this->postJson("/api/pitches/{$this->pitch->id}/reservations", ['starts_at' => '2027-01-20 18:00', 'hours' => 1])
            ->assertNotFound();
    }

    public function test_center_and_pitch_with_upcoming_reservation_cannot_be_deleted(): void
    {
        $this->createReservation('2027-01-15 18:00', '2027-01-15 19:00', ReservationStatus::Active);

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/sports-centers/{$this->center->id}")->assertConflict();
        $this->deleteJson("/api/pitches/{$this->pitch->id}")->assertConflict();

        $this->assertNotSoftDeleted($this->center);
        $this->assertNotSoftDeleted($this->pitch);
    }

    public function test_pitch_in_use_right_now_cannot_be_deleted(): void
    {
        $this->createReservation('2027-01-10 11:00', '2027-01-10 13:00', ReservationStatus::Active);

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/pitches/{$this->pitch->id}")->assertConflict();
    }

    public function test_pitch_with_only_past_reservations_is_deleted(): void
    {
        $this->createReservation('2027-01-05 18:00', '2027-01-05 19:00', ReservationStatus::Finished);

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/pitches/{$this->pitch->id}")->assertOk();

        $this->assertSoftDeleted($this->pitch);
        $this->assertNotSoftDeleted($this->center);
    }

    public function test_owner_without_remaining_centers_can_become_player(): void
    {
        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/sports-centers/{$this->center->id}")->assertOk();

        Sanctum::actingAs($this->createUser(UserRole::Admin));
        $this->patchJson("/api/users/{$this->owner->id}/role", ['role' => 'player'])->assertOk();
    }
}
