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

    protected $fillable = [
        'game_id',
        'ocean_board_id',
        'zone',
        'depth',
    ];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function vessels(): HasMany
    {
        return $this->hasMany(Vessel::class);
    }

    public function activationDiscs(): HasMany
    {
        return $this->hasMany(ActivationDisc::class);
    }

    public function getStaticDataAttribute(): ?array
    {
        return $this->loadStaticBoardData();
    }

    protected function loadStaticBoardData(): ?array
    {
        $filePath = resource_path("data/ocean-boards/zone-{$this->zone}/{$this->ocean_board_id}.json");

        if (file_exists($filePath)) {
            return json_decode(file_get_contents($filePath), true);
        }

        return null;
    }
}
