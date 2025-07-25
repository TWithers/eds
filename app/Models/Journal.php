<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Journal extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'game_player_id',
        'journal_id',
        'action_1_activated',
        'action_2_activated',
    ];

    protected $casts = [
        'action_1_activated' => 'boolean',
        'action_2_activated' => 'boolean',
    ];

    public function gamePlayer(): BelongsTo
    {
        return $this->belongsTo(GamePlayer::class);
    }

    public function activationDiscs(): HasMany
    {
        return $this->hasMany(ActivationDisc::class);
    }

    public function getStaticDataAttribute(): ?array
    {
        return $this->loadStaticJournalData();
    }

    public function getTitleAttribute(): ?string
    {
        $data = $this->getStaticDataAttribute();

        return $data['title'] ?? null;
    }

    public function getActionsAttribute(): array
    {
        $data = $this->getStaticDataAttribute();

        return $data['actions'] ?? [];
    }

    public function getImmediateRewardsAttribute(): array
    {
        $data = $this->getStaticDataAttribute();

        return $data['immediate_rewards'] ?? [];
    }

    public function isActionAvailable(int $actionIndex): bool
    {
        return match ($actionIndex) {
            1 => ! $this->action_1_activated,
            2 => ! $this->action_2_activated,
            default => false,
        };
    }

    protected function loadStaticJournalData(): ?array
    {
        $filePath = resource_path('data/journals.json');

        if (file_exists($filePath)) {
            $journals = json_decode(file_get_contents($filePath), true);

            foreach ($journals as $journal) {
                if ($journal['id'] === $this->journal_id) {
                    return $journal;
                }
            }
        }

        return null;
    }
}
