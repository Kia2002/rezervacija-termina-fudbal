<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Pitch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherTest extends TestCase
{
    use RefreshDatabase;

    private Pitch $pitch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01 12:00');
        Http::preventStrayRequests();

        $owner = User::factory()->make();
        $owner->role = UserRole::Owner;
        $owner->save();

        $this->pitch = $owner->sportsCenters()
            ->create(['name' => 'Arena', 'city' => 'Beograd', 'address' => 'Jove Ilica 154'])
            ->pitches()->create(['name' => 'Teren 1', 'players_per_team' => 5, 'price_per_hour' => 4000]);
    }

    private function weather(string $date)
    {
        return $this->getJson("/api/pitches/{$this->pitch->id}/weather?date=$date");
    }

    public function test_returns_hourly_forecast_and_caches_it(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => [['latitude' => 44.8, 'longitude' => 20.47]]]),
            'api.open-meteo.com/*' => Http::response(['hourly' => [
                'time' => ['2027-01-02T18:00', '2027-01-02T19:00'],
                'temperature_2m' => [4.6, null],
                'precipitation_probability' => [20, null],
                'weather_code' => [61, null],
            ]]),
        ]);

        $expected = [['hour' => 18, 'temperature' => 5, 'rain_chance' => 20, 'description' => 'kiša']];

        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => $expected]);
        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => $expected]);

        Http::assertSentCount(2);
    }

    public function test_returns_empty_list_when_service_is_unavailable(): void
    {
        Http::fake(fn () => Http::failedConnection());

        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_returns_empty_list_when_service_reports_error(): void
    {
        Http::fake(['*' => Http::response([], 500)]);

        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_returns_empty_list_when_service_sends_unexpected_reply(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => [['latitude' => 44.8, 'longitude' => 20.47]]]),
            'api.open-meteo.com/*' => Http::response('nije json'),
        ]);

        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_returns_empty_list_for_unknown_city(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['generationtime_ms' => 0.1])]);

        $this->weather('2027-01-02')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_does_not_call_service_for_dates_without_forecast(): void
    {
        Http::fake();

        $this->weather('2026-12-31')->assertOk()->assertExactJson(['data' => []]);
        $this->weather('2027-02-01')->assertOk()->assertExactJson(['data' => []]);

        Http::assertNothingSent();
    }

    public function test_requires_valid_date(): void
    {
        $this->weather('sutra')->assertStatus(422);
    }
}
