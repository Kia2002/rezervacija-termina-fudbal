<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SportsCenter extends Model
{
    use SoftDeletes;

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
