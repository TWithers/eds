<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivationDisc extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_player_id',
        'ocean_board_id',
        'journal_id',
        'action_type',
        'action_index',
    ];

    public function gamePlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class);
    }

    public function oceanBoard(): BelongsTo
    {
        return $this->belongsTo(OceanBoard::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function isOnOceanBoard(): bool
    {
        return ! is_null($this->ocean_board_id);
    }

    public function isOnJournal(): bool
    {
        return ! is_null($this->journal_id);
    }
}
