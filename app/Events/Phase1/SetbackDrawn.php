<?php

namespace App\Events\Phase1;

use App\Models\DefaultSetBackCard;
use App\States\GameState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class SetbackDrawn extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        public int $setback_card_id,
    ) {}

    public function handle(): void
    {
        ray("Setback card drawn for game {$this->game_id} - the expedition faces unexpected challenges!");

        $setbackCard = DefaultSetBackCard::find($this->setback_card_id);

        if ($setbackCard) {
            ray("Setback '{$setbackCard->name}' has been activated: {$setbackCard->description}");
        }
    }
}
