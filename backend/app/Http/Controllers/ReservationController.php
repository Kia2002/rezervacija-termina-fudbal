<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Pitch;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    private const CANCELLATION_HOURS = 2;

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = match ($user->role) {
            UserRole::Admin => Reservation::query(),
            UserRole::Owner => Reservation::where('user_id', $user->id)
                ->orWhereHas('pitch.sportsCenter', fn ($center) => $center->where('owner_id', $user->id)),
            UserRole::Player => $user->reservations(),
        };

        return ReservationResource::collection(
            $query->with(['pitch.sportsCenter', 'user', 'review'])->orderByDesc('starts_at')->get()
        );
    }

    public function busySlots(Request $request, Pitch $pitch): JsonResponse
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $request->input('date'));

        $slots = $pitch->reservations()
            ->active()
            ->overlapping($day, $day->addDay())
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Reservation $reservation) => [
                'starts_at' => $reservation->starts_at->format('Y-m-d\TH:i:s'),
                'ends_at' => $reservation->ends_at->format('Y-m-d\TH:i:s'),
            ]);

        return response()->json(['data' => $slots]);
    }

    public function store(ReservationRequest $request, Pitch $pitch): JsonResponse
    {
        $reservation = DB::transaction(function () use ($request, $pitch) {
            $lockedPitch = Pitch::lockForUpdate()->findOrFail($pitch->id);
            $lockedUser = User::lockForUpdate()->findOrFail($request->user()->id);

            $isTaken = $lockedPitch->reservations()
                ->active()
                ->overlapping($request->startsAt(), $request->endsAt())
                ->exists();

            abort_if($isTaken, response()->json(['message' => 'Termin je već zauzet.'], 409));

            $isBusy = $lockedUser->reservations()
                ->active()
                ->overlapping($request->startsAt(), $request->endsAt())
                ->exists();

            abort_if($isBusy, response()->json(['message' => 'Već imaš rezervaciju u to vreme.'], 409));

            $reservation = new Reservation([
                'starts_at' => $request->startsAt(),
                'ends_at' => $request->endsAt(),
            ]);
            $reservation->total_price = $lockedPitch->price_per_hour * $request->integer('hours');
            $reservation->pitch()->associate($lockedPitch);
            $reservation->user()->associate($lockedUser);
            $reservation->save();

            return $reservation;
        });

        return (new ReservationResource($reservation->load('pitch.sportsCenter')))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, Reservation $reservation): JsonResponse|ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        if ($reservation->status === ReservationStatus::Cancelled) {
            return response()->json(['message' => 'Rezervacija je već otkazana.'], 409);
        }

        if ($reservation->starts_at->isPast()) {
            return response()->json(['message' => 'Termin je već počeo i ne može da se otkaže.'], 409);
        }

        $managesPitch = $request->user()->can('update', $reservation->pitch);

        if (! $managesPitch && $reservation->starts_at->lt(now()->addHours(self::CANCELLATION_HOURS))) {
            return response()->json(['message' => 'Termin možeš da otkažeš najkasnije 2 sata pre početka.'], 409);
        }

        $reservation->status = ReservationStatus::Cancelled;
        $reservation->save();

        return new ReservationResource($reservation->load('pitch.sportsCenter'));
    }
}
