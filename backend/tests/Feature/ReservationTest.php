<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private Pitch $pitch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01 12:00');
        $this->pitch = $this->createPitch();
    }

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createPitch(): Pitch
    {
        return $this->createUser(UserRole::Owner)->sportsCenters()
            ->create(['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154'])
            ->pitches()->create(['name' => 'Teren 1', 'players_per_team' => 5, 'price_per_hour' => 4000]);
    }

    private function reserve(string $startsAt, int $hours = 1, ?Pitch $pitch = null)
    {
        $id = ($pitch ?? $this->pitch)->id;

        return $this->postJson("/api/pitches/{$id}/reservations", ['starts_at' => $startsAt, 'hours' => $hours]);
    }

    private function actingAsRole(UserRole $role): User
    {
        return Sanctum::actingAs($this->createUser($role));
    }

    public function test_player_can_reserve_and_server_calculates_price(): void
    {
        $this->actingAsRole(UserRole::Player);

        $this->reserve('2027-01-10 18:00', 2)->assertCreated()
            ->assertJsonPath('data.starts_at', '2027-01-10T18:00:00')
            ->assertJsonPath('data.ends_at', '2027-01-10T20:00:00')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.total_price', 8000);
    }

    public static function slots(): array
    {
        return [
            'before' => ['2027-01-10 17:00', 1, 201],
            'after' => ['2027-01-10 20:00', 1, 201],
            'other day' => ['2027-01-11 18:00', 2, 201],
            'same' => ['2027-01-10 18:00', 2, 409],
            'overlaps start' => ['2027-01-10 17:00', 2, 409],
            'overlaps end' => ['2027-01-10 19:00', 2, 409],
            'inside' => ['2027-01-10 19:00', 1, 409],
            'around' => ['2027-01-10 17:00', 3, 409],
        ];
    }

    #[DataProvider('slots')]
    public function test_overlapping_reservations_are_rejected(string $startsAt, int $hours, int $status): void
    {
        $this->actingAsRole(UserRole::Player);
        $this->reserve('2027-01-10 18:00', 2)->assertCreated();

        $this->actingAsRole(UserRole::Player);
        $this->reserve($startsAt, $hours)->assertStatus($status);
    }

    public function test_same_time_on_other_pitch_is_allowed_only_for_other_player(): void
    {
        $otherPitch = $this->createPitch();
        $this->actingAsRole(UserRole::Player);

        $this->reserve('2027-01-10 18:00', 2)->assertCreated();
        $this->reserve('2027-01-10 19:00', 1, $otherPitch)->assertConflict()
            ->assertExactJson(['message' => 'Već imaš rezervaciju u to vreme.']);
        $this->reserve('2027-01-10 20:00', 1, $otherPitch)->assertCreated();

        $this->actingAsRole(UserRole::Player);
        $this->reserve('2027-01-10 19:00', 1, $otherPitch)->assertCreated();
    }

    public static function invalidSlots(): array
    {
        return [
            'past' => ['2026-12-31 18:00', 1, 'starts_at'],
            'half hour' => ['2027-01-10 18:30', 1, 'starts_at'],
            'too early' => ['2027-01-10 07:00', 1, 'starts_at'],
            'past midnight' => ['2027-01-10 23:00', 2, 'starts_at'],
            'too long' => ['2027-01-10 18:00', 4, 'hours'],
            'not a date' => ['sutra', 1, 'starts_at'],
        ];
    }

    #[DataProvider('invalidSlots')]
    public function test_invalid_slots_are_rejected(string $startsAt, int $hours, string $field): void
    {
        $this->actingAsRole(UserRole::Player);

        $this->reserve($startsAt, $hours)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_last_slot_ends_at_midnight(): void
    {
        $this->actingAsRole(UserRole::Player);

        $this->reserve('2027-01-10 23:00')->assertCreated()->assertJsonPath('data.ends_at', '2027-01-11T00:00:00');
    }

    public function test_guest_cannot_reserve(): void
    {
        $this->reserve('2027-01-10 18:00')->assertUnauthorized();
    }

    public function test_every_role_reserves_only_for_itself(): void
    {
        $other = $this->createUser(UserRole::Player);

        foreach (UserRole::cases() as $index => $role) {
            $user = $this->actingAsRole($role);

            $id = $this->postJson("/api/pitches/{$this->pitch->id}/reservations", [
                'starts_at' => '2027-01-1'.$index.' 18:00',
                'hours' => 1,
                'user_id' => $other->id,
            ])->assertCreated()->json('data.id');

            $this->assertDatabaseHas('reservations', ['id' => $id, 'user_id' => $user->id]);
        }
    }

    public function test_owner_sees_and_cancels_own_reservation_on_other_pitch(): void
    {
        $this->actingAsRole(UserRole::Owner);
        $id = $this->reserve('2027-01-10 18:00')->json('data.id');

        $this->getJson('/api/reservations')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->patchJson("/api/reservations/{$id}/cancel")->assertOk();
    }

    public function test_cancelled_reservation_stays_in_database_and_frees_slot(): void
    {
        $player = $this->actingAsRole(UserRole::Player);
        $id = $this->reserve('2027-01-10 18:00')->json('data.id');

        $this->actingAsRole(UserRole::Player);
        $this->patchJson("/api/reservations/{$id}/cancel")->assertForbidden();

        Sanctum::actingAs($player);
        $this->patchJson("/api/reservations/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->patchJson("/api/reservations/{$id}/cancel")->assertConflict();
        $this->assertDatabaseHas('reservations', ['id' => $id, 'status' => 'cancelled']);

        $this->reserve('2027-01-10 18:00')->assertCreated();
    }

    public function test_player_cancels_at_least_two_hours_before_start(): void
    {
        $this->actingAsRole(UserRole::Player);
        $first = $this->reserve('2027-01-10 18:00')->json('data.id');
        $second = $this->reserve('2027-01-10 19:00')->json('data.id');

        $this->travelTo('2027-01-10 16:01');
        $this->patchJson("/api/reservations/{$first}/cancel")->assertConflict();
        $this->patchJson("/api/reservations/{$second}/cancel")->assertOk();

        Sanctum::actingAs($this->pitch->sportsCenter->owner);
        $this->patchJson("/api/reservations/{$first}/cancel")->assertOk();
    }

    public function test_started_reservation_cannot_be_cancelled(): void
    {
        $this->actingAsRole(UserRole::Player);
        $id = $this->reserve('2027-01-10 18:00')->json('data.id');

        $this->travelTo('2027-01-10 18:30');
        $this->patchJson("/api/reservations/{$id}/cancel")->assertConflict();
    }

    public function test_past_reservations_become_finished(): void
    {
        $this->actingAsRole(UserRole::Player);
        $past = $this->reserve('2027-01-10 18:00')->json('data.id');
        $cancelled = $this->reserve('2027-01-10 19:00')->json('data.id');
        $future = $this->reserve('2027-01-10 20:00')->json('data.id');
        $this->patchJson("/api/reservations/{$cancelled}/cancel")->assertOk();

        $this->travelTo('2027-01-10 18:59');
        $this->artisan('reservations:finish')->assertSuccessful();
        $this->assertDatabaseHas('reservations', ['id' => $past, 'status' => 'active']);

        $this->travelTo('2027-01-10 20:30');
        $this->artisan('reservations:finish')->assertSuccessful();
        $this->assertDatabaseHas('reservations', ['id' => $past, 'status' => 'finished']);
        $this->assertDatabaseHas('reservations', ['id' => $cancelled, 'status' => 'cancelled']);
        $this->assertDatabaseHas('reservations', ['id' => $future, 'status' => 'active']);

        $this->patchJson("/api/reservations/{$past}/cancel")->assertConflict();
        $this->postJson("/api/reservations/{$past}/review", ['rating' => 5])->assertCreated();
    }

    public function test_each_role_sees_its_own_reservations(): void
    {
        $player = $this->actingAsRole(UserRole::Player);
        $this->reserve('2027-01-10 18:00');
        $otherPitch = $this->createPitch();
        $this->actingAsRole(UserRole::Player);
        $this->reserve('2027-01-10 18:00', 1, $otherPitch);

        Sanctum::actingAs($player);
        $this->getJson('/api/reservations')->assertJsonCount(1, 'data')->assertJsonPath('data.0.player_name', $player->name);
        Sanctum::actingAs($this->pitch->sportsCenter->owner);
        $this->getJson('/api/reservations')->assertJsonCount(1, 'data')->assertJsonPath('data.0.pitch.id', $this->pitch->id);
        $this->actingAsRole(UserRole::Admin);
        $this->getJson('/api/reservations')->assertJsonCount(2, 'data');
    }

    public function test_guest_sees_busy_slots_without_player_data(): void
    {
        $this->actingAsRole(UserRole::Player);
        $this->reserve('2027-01-10 18:00');
        $this->reserve('2027-01-11 18:00');
        $this->app['auth']->forgetGuards();

        $this->getJson("/api/pitches/{$this->pitch->id}/busy-slots?date=2027-01-10")->assertOk()->assertExactJson([
            'data' => [['starts_at' => '2027-01-10T18:00:00', 'ends_at' => '2027-01-10T19:00:00']],
        ]);
    }
}
