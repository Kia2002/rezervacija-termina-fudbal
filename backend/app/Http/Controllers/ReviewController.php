<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Http\Requests\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function index(Pitch $pitch): AnonymousResourceCollection
    {
        return ReviewResource::collection(
            $pitch->reviews()->with('reservation.user')->orderByDesc('reviews.id')->get()
        );
    }

    public function store(ReviewRequest $request, Reservation $reservation): JsonResponse
    {
        if ($reservation->status === ReservationStatus::Cancelled) {
            return response()->json(['message' => 'Otkazan termin ne može da se oceni.'], 409);
        }

        if ($reservation->ends_at->isFuture()) {
            return response()->json(['message' => 'Termin možeš da oceniš tek kad se završi.'], 409);
        }

        try {
            $review = $reservation->review()->create($request->validated());
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'Ovaj termin je već ocenjen.'], 409);
        }

        return (new ReviewResource($review->load('reservation.user')))->response()->setStatusCode(201);
    }

    public function destroy(Review $review): JsonResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return response()->json(['message' => 'Recenzija je obrisana.']);
    }
}
