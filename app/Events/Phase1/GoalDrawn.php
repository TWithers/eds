<?php

namespace App\Events\Phase1;

use App\Models\DefaultGoalCard;
use App\States\GameState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class GoalDrawn extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        public int $goal_card_id,
    ) {}

    public function handle(): void
    {
        ray("Goal card drawn for game {$this->game_id} - the expedition sets its sights on new objectives!");

        $goalCard = DefaultGoalCard::find($this->goal_card_id);

        if ($goalCard) {
            ray("Goal '{$goalCard->name}' has been activated: {$goalCard->description}");
        }
    }
}
