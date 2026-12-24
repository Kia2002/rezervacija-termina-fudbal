<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PitchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sports_center_id' => $this->sports_center_id,
            'name' => $this->name,
            'players_per_team' => $this->players_per_team,
            'is_indoor' => $this->is_indoor,
            'price_per_hour' => (float) $this->price_per_hour,
            'average_rating' => $this->whenAggregated('reviews', 'rating', 'avg', fn ($average) => round((float) $average, 1)),
            'reviews_count' => $this->whenCounted('reviews'),
            'sports_center' => new SportsCenterResource($this->whenLoaded('sportsCenter')),
        ];
    }
}
