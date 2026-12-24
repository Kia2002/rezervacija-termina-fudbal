<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SportsCenter extends Model
{
    protected $fillable = ['name', 'city', 'address', 'description'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function pitches(): HasMany
    {
        return $this->hasMany(Pitch::class);
    }
}
