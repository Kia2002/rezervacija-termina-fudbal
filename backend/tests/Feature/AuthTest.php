<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $changes = []): array
    {
        return array_merge([
            'name' => 'Pera Peric',
            'email' => 'pera@example.com',
            'password' => 'lozinka123',
            'password_confirmation' => 'lozinka123',
        ], $changes);
    }

    public function test_user_can_register(): void
    {
        $this->postJson('/api/register', $this->registrationData())
            ->assertCreated()
            ->assertJsonPath('user.email', 'pera@example.com')
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role'], 'token'])
            ->assertJsonMissingPath('user.password');
    }

    public function test_user_cannot_choose_own_role(): void
    {
        $this->postJson('/api/register', $this->registrationData(['role' => 'admin']))
            ->assertCreated()
            ->assertJsonPath('user.role', 'player');

        $this->assertDatabaseHas('users', ['email' => 'pera@example.com', 'role' => 'player']);
    }

    public function test_registration_rejects_invalid_data(): void
    {
        User::factory()->create(['email' => 'pera@example.com']);

        $this->postJson('/api/register', $this->registrationData(['password_confirmation' => 'drugo']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token']);
    }

    public function test_login_gives_same_error_for_wrong_email_and_password(): void
    {
        $user = User::factory()->create();
        $message = 'Pogrešan email ili lozinka.';

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'pogresna'])
            ->assertUnauthorized()->assertExactJson(['message' => $message]);
        $this->postJson('/api/login', ['email' => 'nema@example.com', 'password' => 'pogresna'])
            ->assertUnauthorized()->assertExactJson(['message' => $message]);
    }

    public function test_login_attempts_are_limited(): void
    {
        $data = ['email' => 'nema@example.com', 'password' => 'pogresna'];

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/login', $data)->assertUnauthorized();
        }

        $this->postJson('/api/login', $data)->assertTooManyRequests()->assertJsonStructure(['message']);
    }

    public function test_token_stops_working_after_logout(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_errors_are_json_without_accept_header(): void
    {
        $this->get('/api/me')->assertUnauthorized()->assertExactJson(['message' => 'Nisi prijavljen/a.']);
        $this->get('/api/ne-postoji')->assertNotFound()->assertExactJson(['message' => 'Traženi resurs ne postoji.']);
    }

    public function test_wrong_method_and_too_many_attempts_return_json(): void
    {
        $this->delete('/api/login')->assertStatus(405)
            ->assertExactJson(['message' => 'Ova metoda nije podržana na ovoj adresi.']);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/login')->assertUnprocessable();
        }

        $this->postJson('/api/login')->assertTooManyRequests()->assertHeader('Retry-After')
            ->assertExactJson(['message' => 'Previše pokušaja. Pokušajte ponovo za minut.']);
    }
}
