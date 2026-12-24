<?php

namespace App\Http\Controllers;

use App\Http\Requests\PitchRequest;
use App\Http\Resources\PitchResource;
use App\Models\Pitch;
use App\Models\SportsCenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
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

        DB::transaction(function () use ($pitch) {
            $lockedPitch = Pitch::lockForUpdate()->findOrFail($pitch->id);

            abort_if(
                $lockedPitch->reservations()->upcoming()->exists(),
                response()->json(['message' => 'Teren ima zakazane termine i ne može da se obriše.'], 409),
            );

            $lockedPitch->delete();
        });

        return response()->json(['message' => 'Teren je obrisan.']);
    }
}
