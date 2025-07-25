<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GamePlayer extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_id',
        'user_id',
        'player_color',
        'turn_order',
        'is_active',
        'staging_discs',
        'research',
        'reputation',
        'coordination',
        'inspiration',
        'ingenuity',
        'dive_token_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialists(): HasMany
    {
        return $this->hasMany(Specialist::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class);
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function activationDiscs(): HasMany
    {
        return $this->hasMany(ActivationDisc::class);
    }

    public function impactMarkers(): HasMany
    {
        return $this->hasMany(ImpactMarker::class);
    }
}
