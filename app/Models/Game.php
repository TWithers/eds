<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Game extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'mission',
        'current_players',
        'status',
        'current_round',
        'current_phase',
        'current_player_id',
        'ended_at',
    ];

    protected $casts = [
        'ended_at' => 'datetime',
    ];

    public function players(): HasMany
    {
        return $this->hasMany(GamePlayer::class);
    }

    public function currentPlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class, 'current_player_id');
    }

    public function oceanBoards(): HasMany
    {
        return $this->hasMany(OceanBoard::class);
    }
}
