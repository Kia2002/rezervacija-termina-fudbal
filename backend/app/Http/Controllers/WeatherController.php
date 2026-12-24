<?php

namespace App\Http\Controllers;

use App\Models\Pitch;
use App\Services\WeatherService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function show(Request $request, Pitch $pitch, WeatherService $weather): JsonResponse
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $request->input('date'));

        return response()->json(['data' => $weather->forecast($pitch->sportsCenter->city, $day)]);
    }
}
