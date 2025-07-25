<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vessel extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_player_id',
        'ocean_board_id',
        'vessel_index',
    ];

    public function gamePlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class);
    }

    public function oceanBoard(): BelongsTo
    {
        return $this->belongsTo(OceanBoard::class);
    }
}
