<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'starts_at' => $this->starts_at->format('Y-m-d\TH:i:s'),
            'ends_at' => $this->ends_at->format('Y-m-d\TH:i:s'),
            'status' => $this->status,
            'total_price' => (float) $this->total_price,
            'player_name' => $this->whenLoaded('user', fn () => $this->user->name),
            'pitch' => new PitchResource($this->whenLoaded('pitch')),
        ];
    }
}
