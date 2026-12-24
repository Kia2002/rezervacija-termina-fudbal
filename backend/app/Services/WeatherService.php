<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    private const FORECAST_DAYS = 14;

    public function forecast(string $city, CarbonImmutable $day): array
    {
        $today = CarbonImmutable::today();

        if ($day->lt($today) || $day->gt($today->addDays(self::FORECAST_DAYS))) {
            return [];
        }

        $date = $day->toDateString();

        try {
            return Cache::remember(
                'weather:'.md5($city).":$date",
                now()->addHour(),
                fn () => $this->fetchForecast($city, $date),
            );
        } catch (ConnectionException|RequestException) {
            return [];
        }
    }

    private function fetchForecast(string $city, string $date): array
    {
        $location = $this->get('https://geocoding-api.open-meteo.com/v1/search', [
            'name' => $city,
            'count' => 1,
            'language' => 'sr',
            'countryCode' => 'RS',
        ])['results'][0] ?? null;

        if ($location === null) {
            return [];
        }

        $hourly = $this->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => $location['latitude'],
            'longitude' => $location['longitude'],
            'hourly' => 'temperature_2m,precipitation_probability,weather_code',
            'timezone' => 'Europe/Belgrade',
            'start_date' => $date,
            'end_date' => $date,
        ])['hourly'] ?? null;

        if ($hourly === null) {
            return [];
        }

        $forecast = [];

        foreach ($hourly['time'] as $index => $time) {
            if ($hourly['temperature_2m'][$index] === null) {
                continue;
            }

            $forecast[] = [
                'hour' => CarbonImmutable::parse($time)->hour,
                'temperature' => (int) round($hourly['temperature_2m'][$index]),
                'rain_chance' => $hourly['precipitation_probability'][$index],
                'description' => $this->describe($hourly['weather_code'][$index]),
            ];
        }

        return $forecast;
    }

    private function get(string $url, array $query): array
    {
        return Http::connectTimeout(2)->timeout(3)->get($url, $query)->throw()->json() ?? [];
    }

    private function describe(?int $code): string
    {
        return match (true) {
            $code === 0 => 'vedro',
            in_array($code, [1, 2]) => 'delimično oblačno',
            $code === 3 => 'oblačno',
            in_array($code, [45, 48]) => 'magla',
            in_array($code, [51, 53, 55, 56, 57]) => 'rosulja',
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82]) => 'kiša',
            in_array($code, [71, 73, 75, 77, 85, 86]) => 'sneg',
            in_array($code, [95, 96, 99]) => 'grmljavina',
            default => 'nepoznato',
        };
    }
}
