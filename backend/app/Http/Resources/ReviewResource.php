<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reservation_id' => $this->reservation_id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'author_name' => $this->whenLoaded('reservation', fn () => $this->reservation->user->name),
            'created_at' => $this->created_at->format('Y-m-d\TH:i:s'),
        ];
    }
}
