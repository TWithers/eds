<?php

namespace App\Models;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\Models\Traits\HasVerbsState;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    use HasFactory, HasUuids, HasVerbsState;

    protected $guarded = [];

    protected $casts = [
        'status' => GamePhases::class,
        'current_phase' => TurnPhases::class,
        'ended_at' => 'datetime',
    ];

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function oceanBoards(): HasMany
    {
        return $this->hasMany(OceanBoard::class);
    }

    public function mission(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                $missionClass = '\\App\\Missions\\Mission'.$value;

                return app($missionClass);
            }
        );
    }

    public function deploymentZone(): Attribute
    {
        return Attribute::make(
            get: function ($value, $attributes) {
                return app('\\App\\Missions\\Mission'.$attributes['mission'])->deploymentZone ?? $this->oceanBoards()->where('is_mission_launch_zone', true)->first();
            }
        );
    }
}
