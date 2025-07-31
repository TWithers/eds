<?php

namespace App\Events\Phase2;

use App\States\GameState;
use Illuminate\Support\Arr;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class OceanBoardDrawn extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        public int $depth,
        public int $count = 1
    ) {
    }

    public function apply(GameState $gameState)
    {
        ray("Drawing {$this->count} ocean board(s) from depth {$this->depth} for game {$this->game_id} - the ocean reveals its secrets!");
        
        // Draw ocean boards from the deck
        $drawnBoards = $gameState->drawFromDeck('ocean_board_decks.'.$this->depth, $this->count);

        $gameState->drawn_items = Arr::wrap($drawnBoards);
    }
}
