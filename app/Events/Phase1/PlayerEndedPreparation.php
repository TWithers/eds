<?php

namespace App\Events\Phase1;

use App\Enums\PlayerTurnPhases;
use App\Enums\TurnPhases;
use App\Models\Game;
use App\Models\GamePlayer;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class PlayerEndedPreparation extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        #[StateId(PlayerState::class)]
        public string $player_id,
    ) {}

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        ray("Validating end of preparation phase for player {$this->player_id}");

        assert(
            $gameState->current_player_id === $this->player_id,
            'Only the current player can end the preparation phase'
        );

        assert(
            $gameState->turn_phase === TurnPhases::Preparation,
            'Preparation phase must be active to end it'
        );

        assert(
            $playerState->player_turn_phase === PlayerTurnPhases::PreparationComplete,
            'Player must be in the preparation phase to end it'
        );
    }

    public function apply(GameState $gameState, PlayerState $playerState): void
    {
        ray("Player {$this->player_id} has ended the preparation phase - moving to the next phase!");

        $gameState->current_player_index++;

        if ($gameState->current_player_index < count($gameState->player_ids)) {
            ray("Moving to next player: {$gameState->player_ids[$gameState->current_player_index]}");
            $gameState->current_player_id = $gameState->player_ids[$gameState->current_player_index];
        } else {
            ray('All players have ended preparation - resetting to first player, and moving to activation phase');
            // If all players have ended preparation, reset to the first player
            $gameState->current_player_index = 0;
            $gameState->current_player_id = $gameState->player_ids[0];
            $gameState->turn_phase = TurnPhases::Activation;
        }
    }

    public function handle()
    {
        $gameState = GameState::load($this->game_id);

        if ($gameState->current_player_id !== $this->player_id) {
            GamePlayer::find($this->player_id)
                ->update(['is_active' => false]);
            GamePlayer::find($gameState->current_player_id)
                ->update(['is_active' => true]);
        }

        if ($gameState->turn_phase !== TurnPhases::Preparation) {
            Game::findOrFail($this->game_id)
                ->update(['current_phase' => TurnPhases::Activation]);
        }
    }
}
