<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\SportsCenter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SportsCenterTest extends TestCase
{
    use RefreshDatabase;

    private array $centerData = ['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154'];

    private array $pitchData = [
        'name' => 'Teren 1', 'players_per_team' => 5, 'is_indoor' => false, 'price_per_hour' => 4000,
    ];

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    private function createCenter(): SportsCenter
    {
        return $this->createUser(UserRole::Owner)->sportsCenters()->create($this->centerData);
    }

    private function reserve(Pitch $pitch): Reservation
    {
        $reservation = new Reservation(['starts_at' => '2027-01-10 18:00', 'ends_at' => '2027-01-10 19:00']);
        $reservation->total_price = 4000;
        $reservation->user()->associate($this->createUser(UserRole::Player));
        $reservation->pitch()->associate($pitch);
        $reservation->save();

        return $reservation;
    }

    public function test_guest_can_browse_and_filter_centers(): void
    {
        $center = $this->createCenter();
        $center->owner->sportsCenters()->create(['name' => 'Gol', 'city' => 'Niš', 'address' => 'Glavna 1']);

        $this->getJson('/api/sports-centers')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/sports-centers?city=Beograd')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Arena');
        $this->getJson('/api/sports-centers?search=go')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Gol');
    }

    public function test_center_shows_pitches_with_average_rating(): void
    {
        $center = $this->createCenter();
        $pitch = $center->pitches()->create($this->pitchData);
        $this->reserve($pitch)->review()->create(['rating' => 5]);
        $this->reserve($pitch)->review()->create(['rating' => 4]);

        $this->getJson("/api/sports-centers/{$center->id}")->assertOk()
            ->assertJsonPath('data.pitches.0.average_rating', 4.5)
            ->assertJsonPath('data.pitches.0.reviews_count', 2);
        $this->getJson("/api/pitches/{$pitch->id}")->assertOk()
            ->assertJsonPath('data.sports_center.name', 'Arena');
    }

    public function test_guest_cannot_change_data(): void
    {
        $center = $this->createCenter();

        $this->postJson('/api/sports-centers', $this->centerData)->assertUnauthorized();
        $this->deleteJson("/api/sports-centers/{$center->id}")->assertUnauthorized();
    }

    public function test_only_owner_role_can_create_center(): void
    {
        Sanctum::actingAs($this->createUser(UserRole::Player));
        $this->postJson('/api/sports-centers', $this->centerData)
            ->assertForbidden()->assertExactJson(['message' => 'Nemate dozvolu za ovu akciju.']);

        $owner = $this->createUser(UserRole::Owner);
        Sanctum::actingAs($owner);
        $this->postJson('/api/sports-centers', $this->centerData)
            ->assertCreated()->assertJsonPath('data.owner_id', $owner->id);
    }

    public function test_player_and_other_owner_cannot_change_center_or_pitch(): void
    {
        $center = $this->createCenter();
        $pitch = $center->pitches()->create($this->pitchData);

        foreach ([UserRole::Player, UserRole::Owner] as $role) {
            Sanctum::actingAs($this->createUser($role));
            $this->putJson("/api/sports-centers/{$center->id}", $this->centerData)->assertForbidden();
            $this->deleteJson("/api/sports-centers/{$center->id}")->assertForbidden();
            $this->postJson("/api/sports-centers/{$center->id}/pitches", $this->pitchData)->assertForbidden();
            $this->putJson("/api/pitches/{$pitch->id}", $this->pitchData)->assertForbidden();
            $this->deleteJson("/api/pitches/{$pitch->id}")->assertForbidden();
        }
    }

    public function test_owner_manages_own_center_and_pitches(): void
    {
        $center = $this->createCenter();
        Sanctum::actingAs($center->owner);

        $this->putJson("/api/sports-centers/{$center->id}", ['name' => 'Nova Arena'] + $this->centerData)
            ->assertOk()->assertJsonPath('data.name', 'Nova Arena');
        $pitchId = $this->postJson("/api/sports-centers/{$center->id}/pitches", $this->pitchData)
            ->assertCreated()->json('data.id');
        $this->putJson("/api/pitches/{$pitchId}", ['price_per_hour' => 5000] + $this->pitchData)
            ->assertOk()->assertJsonPath('data.price_per_hour', 5000);
        $this->deleteJson("/api/pitches/{$pitchId}")->assertOk();
        $this->deleteJson("/api/sports-centers/{$center->id}")->assertOk();
        $this->assertDatabaseCount('sports_centers', 0);
    }

    public function test_admin_can_change_any_center(): void
    {
        $center = $this->createCenter();
        Sanctum::actingAs($this->createUser(UserRole::Admin));

        $this->putJson("/api/sports-centers/{$center->id}", $this->centerData)->assertOk();
    }

    public function test_pitch_with_reservations_cannot_be_deleted(): void
    {
        $center = $this->createCenter();
        $pitch = $center->pitches()->create($this->pitchData);
        $this->reserve($pitch);
        Sanctum::actingAs($center->owner);

        $this->deleteJson("/api/pitches/{$pitch->id}")->assertConflict();
        $this->deleteJson("/api/sports-centers/{$center->id}")->assertConflict();
        $this->assertModelExists($pitch);
    }

    public function test_invalid_pitch_returns_serbian_errors(): void
    {
        $center = $this->createCenter();
        Sanctum::actingAs($center->owner);

        $this->postJson("/api/sports-centers/{$center->id}/pitches", ['players_per_team' => 20] + $this->pitchData)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Podaci nisu ispravni.')
            ->assertJsonPath('errors.players_per_team.0', 'Polje broj igrača po timu mora biti između 3 i 11.');
    }
}
