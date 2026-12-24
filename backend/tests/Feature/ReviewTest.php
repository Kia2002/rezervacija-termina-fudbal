<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private Pitch $pitch;

    private User $player;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 12:00');
        $this->pitch = $this->createUser(UserRole::Owner)->sportsCenters()
            ->create(['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154'])
            ->pitches()->create(['name' => 'Teren 1', 'players_per_team' => 5, 'price_per_hour' => 4000]);
        $this->player = $this->createUser(UserRole::Player);
    }

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createReservation(string $startsAt, string $endsAt): Reservation
    {
        $reservation = new Reservation(['starts_at' => $startsAt, 'ends_at' => $endsAt]);
        $reservation->total_price = 4000;
        $reservation->pitch()->associate($this->pitch);
        $reservation->user()->associate($this->player);
        $reservation->save();

        return $reservation;
    }

    private function review(Reservation $reservation, array $data = ['rating' => 5, 'comment' => 'Odlican teren'])
    {
        return $this->postJson("/api/reservations/{$reservation->id}/review", $data);
    }

    public function test_player_reviews_finished_reservation_once_and_everyone_sees_it(): void
    {
        $reservation = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');
        Sanctum::actingAs($this->player);

        $this->review($reservation)->assertCreated()->assertJsonPath('data.rating', 5);
        $this->review($reservation)->assertConflict();
        $this->getJson('/api/reservations')
            ->assertJsonPath('data.0.review.rating', 5)
            ->assertJsonPath('data.0.is_mine', true);

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/pitches/{$this->pitch->id}/reviews")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author_name', $this->player->name);
    }

    public function test_unfinished_and_cancelled_reservations_cannot_be_reviewed(): void
    {
        $running = $this->createReservation('2027-01-10 11:00', '2027-01-10 13:00');
        $cancelled = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');
        $cancelled->status = ReservationStatus::Cancelled;
        $cancelled->save();
        Sanctum::actingAs($this->player);

        $this->review($running)->assertConflict();
        $this->review($cancelled)->assertConflict();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_only_the_person_who_reserved_can_review(): void
    {
        $reservation = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');

        $this->review($reservation)->assertUnauthorized();

        foreach (UserRole::cases() as $role) {
            Sanctum::actingAs($this->createUser($role));
            $this->review($reservation)->assertForbidden();
        }
    }

    public function test_owner_cannot_review_own_pitch(): void
    {
        $this->player = $this->pitch->sportsCenter->owner;
        $reservation = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');
        Sanctum::actingAs($this->player);

        $this->review($reservation)->assertForbidden();
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $reservation = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');
        Sanctum::actingAs($this->player);

        $this->review($reservation, ['rating' => 6])->assertUnprocessable()->assertJsonValidationErrors('rating');
        $this->review($reservation, [])->assertUnprocessable()->assertJsonValidationErrors('rating');
    }

    public function test_only_author_or_admin_can_delete_review(): void
    {
        $reservation = $this->createReservation('2027-01-09 18:00', '2027-01-09 19:00');
        $review = $reservation->review()->create(['rating' => 1]);

        Sanctum::actingAs($this->pitch->sportsCenter->owner);
        $this->deleteJson("/api/reviews/{$review->id}")->assertForbidden();

        Sanctum::actingAs($this->player);
        $this->deleteJson("/api/reviews/{$review->id}")->assertOk();

        $review = $reservation->review()->create(['rating' => 1]);
        Sanctum::actingAs($this->createUser(UserRole::Admin));
        $this->deleteJson("/api/reviews/{$review->id}")->assertOk();
        $this->assertDatabaseCount('reviews', 0);
    }
}
