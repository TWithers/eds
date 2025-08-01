<?php

namespace App\States;

use App\Enums\Reward;
use Illuminate\Support\Collection;
use Thunk\Verbs\State;

class PlayerState extends State
{
    public bool $is_active = false;

    // Player Attributes (Track Levels)
    public int $reputation = 0;

    public int $inspiration = 0;

    public int $coordination = 0;

    public int $ingenuity = 0;

    // Resources
    public int $research = 0;

    public int $staging_discs = 0;

    public ?string $current_dive_token_id = null;

    public array $specialists = []; // Recruited specialists

    public array $journals = [];

    // Turn State
    public bool $has_passed = false;

    public array $activation_disc_ids = [];

    public array $impact_marker_ids = [];

    public int $unused_impact_tokens = 0;

    public int $available_promotions = 0;

    public int $available_stat_points = 0;

    // Vessel Management
    public array $vessels = [
        'vessel_1' => ['ocean_board_id' => null],
        'vessel_2' => ['ocean_board_id' => null],
        'vessel_3' => ['ocean_board_id' => null],
    ];

    public function grantReward(Reward $reward): void
    {
        switch ($reward) {
            case Reward::Disc:
                $this->staging_discs += 1;
                break;
            case Reward::Research:
                $this->research += 1;
                break;
            case Reward::Reputation:
                $this->reputation += 1;
                break;
            case Reward::Inspiration:
                $this->inspiration += 1;
                break;
            case Reward::Coordination:
                $this->coordination += 1;
                break;
            case Reward::Ingenuity:
                $this->ingenuity += 1;
                break;
            case Reward::Impact:
                $this->unused_impact_tokens += 1;
                break;
            case Reward::Promotion:
                $this->available_promotions += 1;
                break;
            case Reward::LowestAttributeBoost:
                $lowestAttribute = min($this->reputation, $this->inspiration, $this->coordination, $this->ingenuity);
                if ($lowestAttribute === $this->reputation) {
                    $this->reputation += 1;
                } elseif ($lowestAttribute === $this->inspiration) {
                    $this->inspiration += 1;
                } elseif ($lowestAttribute === $this->coordination) {
                    $this->coordination += 1;
                } else {
                    $this->ingenuity += 1;
                }
                break;
            case Reward::AnyAttributeBoost:
                $this->available_stat_points += 1;
                break;
            case Reward::GainResearchForDisc:
                throw new \Exception('This reward type should not flow through here.');
                break;
        }
    }

    public function getLevel(string $attribute): int
    {
        $propertyMap = [
            'recruitment' => 'reputation',
            'effort' => 'inspiration',
            'reassignment' => 'coordination',
            'technology' => 'ingenuity',
        ];

        if (! array_key_exists($attribute, $propertyMap)) {
            throw new \InvalidArgumentException("Invalid attribute: {$attribute}");
        }

        return match ($this->{$propertyMap[$attribute]}) {
            0, 1 => 1,
            2, 3 => 2,
            4, 5, 6 => 3,
            7, 8 , 9 => 4,
            default => 5,
        };
    }

    public function getRecruitmentLevel(): int
    {
        return $this->getLevel('recruitment');
    }

    public function getEffortLevel(): int
    {
        return $this->getLevel('effort');
    }

    public function getReassignmentLevel(): int
    {
        return $this->getLevel('reassignment');
    }

    public function getTechnologyLevel(): int
    {
        return $this->getLevel('technology');
    }


    /**
     * Get all published journals as a collection
     */
    public function publishedJournals(): Collection
    {
        return collect($this->published_journal_ids)->map(function ($id) {
            return $this->loadJournalData($id);
        });
    }

    /**
     * Check if player can recruit a specialist
     */
    public function canRecruitSpecialist(array $specialist): bool
    {
        $requirements = $specialist['requirements'] ?? [];

        foreach ($requirements as $attribute => $required_level) {
            if ($this->{$attribute} < $required_level) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if player can publish a journal
     */
    public function canPublishJournal(array $journal): bool
    {
        $cost = $journal['research_cost'] ?? 0;

        return $this->research >= $cost;
    }

    /**
     * Check if player can move a vessel to a specific depth
     */
    public function canMoveToDepth(int $depth): bool
    {
        return $this->technology >= $depth;
    }

    /**
     * Get available dive token values
     */
    public function getAvailableDiveTokens(): array
    {
        return array_filter($this->dive_tokens, fn ($token) => ! $token['used']);
    }

    /**
     * Check if player has available actions
     */
    public function hasAvailableActions(): bool
    {
        return ! empty($this->available_actions);
    }

    /**
     * Get staging area disc count
     */
    public function getStagingDiscCount(): int
    {
        return $this->staging_discs;
    }

    /**
     * Add research points
     */
    public function addResearch(int $amount): void
    {
        $this->research += $amount;
    }

    /**
     * Spend research points
     */
    public function spendResearch(int $amount): bool
    {
        if ($this->research >= $amount) {
            $this->research -= $amount;

            return true;
        }

        return false;
    }

    /**
     * Advance attribute track
     */
    public function advanceAttribute(string $attribute, int $levels = 1): void
    {
        if (property_exists($this, $attribute)) {
            $this->{$attribute} += $levels;
        }
    }

    /**
     * Reset turn state for new round
     */
    public function resetTurnState(): void
    {
        $this->has_passed = false;
        $this->available_actions = [];
        $this->completed_actions = [];
        $this->staged_actions = [];
    }

    /**
     * Load specialist data (helper method)
     */
    private function loadSpecialistData(string $id): array
    {
        // This would typically load from a static data file or cache
        return ['id' => $id, 'name' => 'Unknown Specialist'];
    }

    /**
     * Load journal data (helper method)
     */
    private function loadJournalData(string $id): array
    {
        // This would typically load from a static data file or cache
        return ['id' => $id, 'title' => 'Unknown Journal'];
    }

    /**
     * Check if this is the current player's turn
     */
    public function isMyTurn(GameState $gameState): bool
    {
        return $gameState->current_player_id === $this->id;
    }

    /**
     * Get player's total score (for end game)
     */
    public function getTotalScore(): int
    {
        return $this->reputation +
               $this->inspiration +
               $this->coordination +
               $this->ingenuity +
               $this->impact_points;
    }
}
