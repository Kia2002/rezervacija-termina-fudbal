<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pitch extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'players_per_team', 'is_indoor', 'price_per_hour'];

    protected function casts(): array
    {
        return [
            'is_indoor' => 'boolean',
            'price_per_hour' => 'decimal:2',
        ];
    }

    public function sportsCenter(): BelongsTo
    {
        return $this->belongsTo(SportsCenter::class)->withTrashed();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Reservation::class);
    }
}
