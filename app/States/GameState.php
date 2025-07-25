<?php

namespace App\States;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use Illuminate\Support\Collection;
use Thunk\Verbs\State;

class GameState extends State
{
    // Game Setup & Status
    public GamePhases $game_phase = GamePhases::Creation;

    public TurnPhases $turn_phase = TurnPhases::Preparation;

    // Game Progress
    public int $current_round = 1;

    public ?string $current_player_id = null;

    public array $player_ids = [];

    public int $player_count = 0;

    public int $wave_marker_position = 0;

    public array $journal_deck = [];

    public array $anchor_journal_deck = [];

    public array $specialist_tray = [];

    public array $dive_token_supply = [];

    public array $goal_card_deck = [];

    public array $setback_card_deck = [];

    /**
     * Get all players in the game as a collection of PlayerState objects
     */
    public function players(): Collection
    {
        return collect($this->player_ids)->map(fn ($id) => PlayerState::load($id));
    }

    /**
     * Get the currently active player
     */
    public function activePlayer(): ?PlayerState
    {
        return $this->current_player_id ? PlayerState::load($this->current_player_id) : null;
    }

    /**
     * Check if a specific player is in this game
     */
    public function hasPlayer(string $playerId): bool
    {
        return in_array($playerId, $this->player_ids);
    }

    /**
     * Move to the next player in turn order
     */
    public function moveToNextPlayer(): void
    {
        if (empty($this->turn_order)) {
            return;
        }

        $currentIndex = array_search($this->current_player_id, $this->turn_order);
        $nextIndex = ($currentIndex + 1) % count($this->turn_order);
        $this->current_player_id = $this->turn_order[$nextIndex];
        $this->wave_marker_position = $nextIndex;
    }

    /**
     * Check if the game is ready to start
     */
    public function canStart(): bool
    {
        return $this->created &&
               ! $this->started &&
               $this->player_count >= 1 &&
               $this->player_count <= $this->max_players;
    }

    /**
     * Check if it's a specific phase
     */
    public function isPhase(string $phase): bool
    {
        return $this->current_phase === $phase;
    }

    /**
     * Check if the round should advance
     */
    public function shouldAdvanceRound(): bool
    {
        return $this->current_phase === 'staging' &&
               $this->allPlayersHavePassed();
    }

    /**
     * Check if all players have passed their turns
     */
    private function allPlayersHavePassed(): bool
    {
        return $this->players()->every(fn (PlayerState $player) => $player->has_passed);
    }

    /**
     * Get the first player (host)
     */
    public function getHost(): ?PlayerState
    {
        return $this->player_ids ? PlayerState::load($this->player_ids[0]) : null;
    }
}
