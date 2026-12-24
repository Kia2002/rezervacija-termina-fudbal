<?php

namespace App\Http\Controllers;

use App\Http\Requests\SportsCenterRequest;
use App\Http\Resources\SportsCenterResource;
use App\Models\SportsCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SportsCenterController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
        ]);

        $centers = SportsCenter::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['city'] ?? null, fn ($query, $city) => $query->where('city', $city))
            ->withCount('pitches')
            ->orderBy('name')
            ->get();

        return SportsCenterResource::collection($centers);
    }

    public function store(SportsCenterRequest $request): JsonResponse
    {
        $center = $request->user()->sportsCenters()->create($request->validated());

        return (new SportsCenterResource($center))->response()->setStatusCode(201);
    }

    public function show(SportsCenter $sportsCenter): SportsCenterResource
    {
        $sportsCenter->load([
            'pitches' => fn ($query) => $query->withAvg('reviews', 'rating')->withCount('reviews'),
        ]);

        return new SportsCenterResource($sportsCenter);
    }

    public function update(SportsCenterRequest $request, SportsCenter $sportsCenter): SportsCenterResource
    {
        $sportsCenter->update($request->validated());

        return new SportsCenterResource($sportsCenter);
    }

    public function destroy(SportsCenter $sportsCenter): JsonResponse
    {
        Gate::authorize('delete', $sportsCenter);

        if ($sportsCenter->pitches()->has('reservations')->exists()) {
            return response()->json(['message' => 'Centar ima rezervacije i ne može da se obriše.'], 409);
        }

        $sportsCenter->delete();

        return response()->json(['message' => 'Centar je obrisan.']);
    }
}
