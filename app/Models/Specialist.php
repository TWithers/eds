<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Specialist extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_player_id',
        'specialist_id',
        'is_promoted',
        'is_activated',
    ];

    protected $casts = [
        'is_promoted' => 'boolean',
        'is_activated' => 'boolean',
    ];

    public function gamePlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class);
    }

    public function getStaticDataAttribute(): ?array
    {
        return $this->loadStaticSpecialistData();
    }

    public function getNameAttribute(): ?string
    {
        $data = $this->getStaticDataAttribute();

        return $data['name'] ?? null;
    }

    public function getActionsAttribute(): array
    {
        $data = $this->getStaticDataAttribute();

        if ($this->is_promoted) {
            return $data['senior']['actions'] ?? [];
        }

        return $data['junior']['actions'] ?? [];
    }

    public function getPromotionRewardsAttribute(): array
    {
        $data = $this->getStaticDataAttribute();

        return $data['promotion'] ?? [];
    }

    protected function loadStaticSpecialistData(): ?array
    {
        $filePath = resource_path('data/specialists.json');

        if (file_exists($filePath)) {
            $specialists = json_decode(file_get_contents($filePath), true);

            foreach ($specialists as $specialist) {
                if ($specialist['id'] === $this->specialist_id) {
                    return $specialist;
                }
            }
        }

        return null;
    }
}
