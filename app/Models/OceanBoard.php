<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OceanBoard extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = [];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function defaultBoard(): BelongsTo
    {
        return $this->belongsTo(DefaultOceanBoard::class, 'ocean_board_id');
    }

    public function activationDiscs(): HasMany
    {
        return $this->hasMany(ActivationDisc::class);
    }
}
