<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImpactMarker extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_player_id',
        'hex_q',
        'hex_r',
        'hex_s',
        'points_earned',
    ];

    public function gamePlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class);
    }

    public function getCoordinatesAttribute(): array
    {
        return [
            'q' => $this->hex_q,
            'r' => $this->hex_r,
            's' => $this->hex_s,
        ];
    }

    public function isValidHexCoordinate(): bool
    {
        return ($this->hex_q + $this->hex_r + $this->hex_s) === 0;
    }
}
