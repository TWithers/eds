<?php

namespace App\States;

use Illuminate\Support\Collection;
use Thunk\Verbs\State;

class PlayerState extends State
{
    // Player Identity
    public ?string $user_id = null;

    public string $player_color = 'red'; // red, blue, yellow, purple

    public int $turn_order = 1;

    public bool $is_active = true;

    public bool $setup_complete = false;

    // Player Attributes (Track Levels)
    public int $reputation = 0;

    public int $inspiration = 0;

    public int $coordination = 0;

    public int $ingenuity = 0;

    // Resources
    public int $research = 0;

    public int $staging_discs = 0;


    public array $dive_tokens = []; // Dive tokens available for player

    public ?string $current_dive_token_id = null;

    public array $specialist_ids = []; // Recruited specialists

    public array $journal_ids = []; // Published journals

    // Turn State
    public bool $has_passed = false;

    public array $activation_disc_ids = [];

    public array $impact_marker_ids = [];

    // Vessel Management
    public array $vessels = [
        'vessel_1' => ['ocean_board_id' => null, 'zone' => null],
        'vessel_2' => ['ocean_board_id' => null, 'zone' => null],
        'vessel_3' => ['ocean_board_id' => null, 'zone' => null],
    ];

    /**
     * Get all specialists as a collection
     */
    public function specialists(): Collection
    {
        return collect($this->specialist_ids)->map(function ($id) {
            // Load specialist data from static data or state
            return $this->loadSpecialistData($id);
        });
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
