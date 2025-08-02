<?php

namespace App\Events\Phase1;

use App\Enums\PlayerTurnPhases;
use App\Enums\TurnPhases;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class RoundStarted extends Event
{
    protected Game $game;

    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
    ) {
        $this->game = Game::findOrFail($this->game_id)->load('players');
    }

    public function validate(GameState $state): void
    {
        ray("Validating round start for game {$this->game_id} - checking round progression");

        assert($state->game_phase->value === 'in_progress', 'Game must be in progress to start a new round');

        $maxRounds = $this->game->mode === 'solo' ? 7 : 6;
        assert($state->current_round < $maxRounds, "Cannot start round beyond maximum ({$maxRounds} for {$this->game->mode} mode)");
    }

    public function apply(GameState $state): void
    {
        ray('Starting round '.($state->current_round + 1)." for game $this->game_id - resetting phases and advancing game state");

        // Increment the round
        $state->current_round += 1;

        // Reset game turn phase to preparation
        $state->turn_phase = TurnPhases::Preparation;

        // Reset wave marker to first player
        $state->wave_marker_position = ($state->current_round - 1) % count($state->player_ids);
        $state->current_player_index = $state->wave_marker_position;
        $state->current_player_id = $state->player_ids[$state->wave_marker_position];

        // Reset all player turn phases to recruitment
        foreach ($state->player_ids as $playerId) {
            $playerState = PlayerState::load($playerId);
            $playerState->player_turn_phase = PlayerTurnPhases::Recruitment;
            $playerState->has_passed = false;
        }
    }

    public function handle(): void
    {
        ray("Processing round {$this->state(GameState::class)->current_round} start for game {$this->game_id}");

        $game = Game::with('players')->findOrFail($this->game_id);
        $gameState = $this->state(GameState::class);

        // Update database
        $game->current_round = $gameState->current_round;
        $game->current_phase = $gameState->turn_phase;
        $game->save();

        // Reset player database states
        foreach ($game->players as $player) {
            $player->is_active = $gameState->current_player_id === $player->id;
            $player->save();
        }
    }

    public function fired(): void
    {
        ray("Round {$this->state(GameState::class)->current_round} begins! Drawing cards based on round and game mode");

        $gameState = $this->state(GameState::class);
        $currentRound = $gameState->current_round;

        // Determine card drawing based on round and mode
        if ($currentRound <= 3) {
            // Rounds 1-3: Draw goal cards
            if (count($gameState->goal_card_deck) > 0) {
                $drawnGoals = $gameState->drawFromDeck('goal_card_deck', 1);
                $gameState->active_goals = array_merge($gameState->active_goals, $drawnGoals);

                GoalDrawn::fire(
                    game_id: $this->game_id,
                    goal_card_id: $drawnGoals[0]
                );
            }
        } else {
            // Rounds 4-6 (co-op/competitive) or 4-7 (solo): Draw setback cards
            $maxRounds = $this->game->mode === 'solo' ? 7 : 6;

            if ($currentRound <= $maxRounds && count($gameState->setback_card_deck) > 0) {
                $drawnSetbacks = $gameState->drawFromDeck('setback_card_deck', 1);
                $gameState->active_setbacks = array_merge($gameState->active_setbacks, $drawnSetbacks);

                SetbackDrawn::fire(
                    game_id: $this->game_id,
                    setback_card_id: $drawnSetbacks[0]
                );
            }
        }
    }
}
