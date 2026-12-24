<?php

namespace App\Http\Controllers;

use App\Http\Requests\PitchRequest;
use App\Http\Resources\PitchResource;
use App\Models\Pitch;
use App\Models\SportsCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class PitchController extends Controller
{
    public function index(SportsCenter $sportsCenter): AnonymousResourceCollection
    {
        return PitchResource::collection($sportsCenter->pitches()->orderBy('name')->get());
    }

    public function store(PitchRequest $request, SportsCenter $sportsCenter): JsonResponse
    {
        $pitch = $sportsCenter->pitches()->create($request->validated());

        return (new PitchResource($pitch))->response()->setStatusCode(201);
    }

    public function show(Pitch $pitch): PitchResource
    {
        $pitch->load('sportsCenter')->loadAvg('reviews', 'rating')->loadCount('reviews');

        return new PitchResource($pitch);
    }

    public function update(PitchRequest $request, Pitch $pitch): PitchResource
    {
        $pitch->update($request->validated());

        return new PitchResource($pitch);
    }

    public function destroy(Pitch $pitch): JsonResponse
    {
        Gate::authorize('delete', $pitch);

        if ($pitch->reservations()->exists()) {
            return response()->json(['message' => 'Teren ima rezervacije i ne može da se obriše.'], 409);
        }

        $pitch->delete();

        return response()->json(['message' => 'Teren je obrisan.']);
    }
}
