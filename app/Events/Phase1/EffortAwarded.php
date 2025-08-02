<?php

namespace App\Events\Phase1;

use App\Enums\PlayerTurnPhases;
use App\Enums\Reward;
use App\Enums\TurnPhases;
use App\Models\GamePlayer;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class EffortAwarded extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        #[StateId(PlayerState::class)]
        public string $player_id,
    ) {}

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        ray('Validating effort award for player '.$this->player_id);

        assert(
            $gameState->current_player_id === $this->player_id,
            'Only the current player can be awarded effort'
        );

        assert(
            $gameState->turn_phase === TurnPhases::Preparation,
            'Effort can only be awarded during the preparation phase'
        );

        assert($playerState->player_turn_phase === PlayerTurnPhases::Effort,
            'Player must be in the effort phase to receive effort'
        );
    }

    public function apply(PlayerState $state): void
    {
        $level = $state->getEffortLevel();
        for ($i = 0; $i < $level; $i++) {
            $state->grantReward(Reward::Disc);
        }

        $state->player_turn_phase = PlayerTurnPhases::Reassignment; // Move to the next phase after awarding effort

        ray("Effort has been awarded - the crew's hard work pays off! Player {$this->player_id} receives {$level} staging discs.");
    }

    public function handle(): void
    {
        GamePlayer::find($this->player_id)
            ->update([
                'staging_discs' => PlayerState::load($this->player_id)->staging_discs,
            ]);
    }
}
