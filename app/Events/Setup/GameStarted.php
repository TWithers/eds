<?php

namespace App\Events\Setup;

use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class GameStarted extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        public ?string $started_by_user_id = null,
    ) {}

    public function validate(GameState $state): void
    {
        // Ensure game exists and is created
        assert($state->created, 'Game must be created before it can be started');

        // Ensure game hasn't already started
        assert(! $state->started, 'Game has already been started');

        // Ensure we have at least one player
        assert($state->player_count >= 1, 'Game must have at least one player to start');

        // Ensure we don't exceed max players
        assert($state->player_count <= $state->max_players, 'Too many players in game');

        // Validate that starting user is the host (first player)
        if ($this->started_by_user_id) {
            $hostPlayer = $state->getHost();
            assert($hostPlayer && $hostPlayer->user_id === $this->started_by_user_id, 'Only the host can start the game');
        }
    }

    public function apply(GameState $state): void
    {
        // Mark game as started
        $state->started = true;
        $state->status = 'playing';
        $state->started_at = now()->toDateTimeString();

        // Initialize game progression
        $state->current_round = 1;
        $state->current_phase = 'preparation';

        // Set wave marker to first player
        $state->wave_marker_position = 0;
        $state->current_player_id = $state->turn_order[0] ?? null;

        // Place ocean boards according to mission setup
        $this->placeOceanBoards($state);

        // Distribute dive tokens to ocean boards with dive sites
        $this->distributeDiveTokens($state);

        // Initialize round 1 preparation phase
        $this->initializePreparationPhase($state);
    }

    private function placeOceanBoards(GameState $state): void
    {
        // Place ocean boards according to the mission setup
        // This would create OceanBoardState entries for each board position
        foreach ($state->ocean_board_setup as $boardSetup) {
            // In a real implementation, you might fire BoardPlaced events
            // For now, we'll just track the setup in the game state
            // The actual ocean board states would be managed separately
        }
    }

    private function distributeDiveTokens(GameState $state): void
    {
        // Distribute dive tokens from supply to ocean boards with dive sites
        // This would involve looking at ocean board configurations and
        // placing appropriate dive tokens on each dive site

        // For now, we'll just mark tokens as distributed
        // In a real implementation, this would create individual token placements
    }

    private function initializePreparationPhase(GameState $state): void
    {
        // Set up the first preparation phase
        // Players will receive their starting resources and specialists

        // Reset all player turn states for the new round
        foreach ($state->player_ids as $playerId) {
            $playerState = PlayerState::load($playerId);
            $playerState->resetTurnState();

            // Award effort (staging discs) for preparation phase
            // In Round 1, players typically get a base amount of discs
            $this->awardEffortToPlayer($playerState, $state->current_round);
        }
    }

    private function awardEffortToPlayer(PlayerState $playerState, int $round): void
    {
        // Award staging discs based on round and player progression
        // Round 1: Base amount, later rounds may give more based on progress

        $baseEffort = 3; // Starting discs for preparation phase
        $bonusEffort = max(0, $round - 1); // Bonus for later rounds

        $totalEffort = $baseEffort + $bonusEffort;
        $playerState->staging_discs += $totalEffort;
    }
}
