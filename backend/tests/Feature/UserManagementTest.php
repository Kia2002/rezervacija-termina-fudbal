<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_admin_lists_users_and_changes_role(): void
    {
        $player = $this->createUser(UserRole::Player);
        Sanctum::actingAs($this->createUser(UserRole::Admin));

        $this->getJson('/api/users')->assertOk()->assertJsonCount(2, 'data')->assertJsonMissingPath('data.0.password');
        $this->patchJson("/api/users/{$player->id}/role", ['role' => 'owner'])->assertOk()->assertJsonPath('data.role', 'owner');
        $this->patchJson("/api/users/{$player->id}/role", ['role' => 'sef'])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertSame(UserRole::Owner, $player->fresh()->role);
    }

    public function test_others_cannot_manage_users(): void
    {
        $target = $this->createUser(UserRole::Player);
        $this->getJson('/api/users')->assertUnauthorized();

        foreach ([UserRole::Player, UserRole::Owner] as $role) {
            $user = $this->createUser($role);
            Sanctum::actingAs($user);
            $this->getJson('/api/users')->assertForbidden();
            $this->patchJson("/api/users/{$target->id}/role", ['role' => 'admin'])->assertForbidden();
            $this->patchJson("/api/users/{$user->id}/role", ['role' => 'admin'])->assertForbidden();
        }
    }

    public function test_there_is_only_one_admin(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $player = $this->createUser(UserRole::Player);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$admin->id}/role", ['role' => 'player'])->assertConflict();
        $this->patchJson("/api/users/{$player->id}/role", ['role' => 'admin'])->assertUnprocessable();
    }

    public function test_owner_returned_to_player_keeps_center_but_loses_access(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $owner = $this->createUser(UserRole::Owner);
        $data = ['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154'];
        $center = $owner->sportsCenters()->create($data);

        Sanctum::actingAs($admin);
        $this->patchJson("/api/users/{$owner->id}/role", ['role' => 'player'])->assertOk()->assertJsonPath('data.role', 'player');

        Sanctum::actingAs($owner->fresh());
        $this->putJson("/api/sports-centers/{$center->id}", $data)->assertForbidden();
        $this->deleteJson("/api/sports-centers/{$center->id}")->assertForbidden();
        $this->postJson('/api/sports-centers', $data)->assertForbidden();
        $this->getJson("/api/sports-centers/{$center->id}")->assertOk();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/users/{$owner->id}/role", ['role' => 'owner'])->assertOk();
        Sanctum::actingAs($owner->fresh());
        $this->putJson("/api/sports-centers/{$center->id}", $data)->assertOk();
    }
}
