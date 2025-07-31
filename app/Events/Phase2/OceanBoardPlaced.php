<?php

namespace App\Events\Phase2;

use App\Enums\Action;
use App\Events\PlayerRewarded;
use App\Models\DefaultOceanBoard;
use App\Models\Game;
use App\States\GameState;
use App\States\OceanBoardState;
use App\ValueObjects\OceanBoardFeature;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;
use Thunk\Verbs\Facades\Verbs;

class OceanBoardPlaced extends Event
{
    protected ?DefaultOceanBoard $board = null;

    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        #[StateId(OceanBoardState::class)]
        public ?string $board_id,
        public int $oceanBoardId,
        public string $column,
        public bool $isLaunchZone = false,
        public ?string $playerId = null,
    ) {
        $this->board_id ??= Str::uuid7()->toString(); // Ensure boardId is nullable
    }

    public function validate(GameState $state)
    {
        ray("Ocean board {$this->oceanBoardId} is being placed in column {$this->column} - checking that this board isn't already in play");
        
        // Ensure game exists
        assert(! in_array($this->board_id, $state->ocean_board_ids), 'Ocean board already exists');
    }

    public function apply(GameState $gameState, OceanBoardState $oceanBoardState)
    {
        ray("Ocean board {$this->oceanBoardId} settles into place! Its features are activated and dive tokens are distributed to diving sites");
        
        // Add ocean board to game state
        $gameState->ocean_board_ids[] = $this->board_id;

        $oceanBoardState->features = $this->getBoard()->features->map(fn ($feature) => [
            'id' => $feature->id,
            'actionable' => $feature->type !== Action::Dive,
            'disc_id' => null,
        ])->toArray();

        $oceanBoardState->dive_token_stacks = $this->getBoard()->features
            ->where('type', Action::Dive)
            ->map(function (OceanBoardFeature $feature) use ($gameState) {
                return $gameState->drawFromDeck('dive_token_supply', $feature->diveTokens ?? 0);
            })
            ->toArray();

        foreach ($gameState->drawn_items as $item) {
            if ($item !== $this->oceanBoardId) {
                $board = DefaultOceanBoard::findOrFail($item);
                $gameState->ocean_board_decks[$board->zone][] = $item;
            }
        }
        $gameState->drawn_items = []; // Clear drawn items after processing
    }

    public function handle()
    {
        ray("Ocean board {$this->oceanBoardId} has been recorded in game {$this->game_id} at depth {$this->getBoard()->zone}, column {$this->column}");
        
        Verbs::unlessReplaying(function () {
            Game::findOrFail($this->game_id)
                ->oceanBoards()
                ->create([
                    'id' => $this->board_id,
                    'ocean_board_id' => $this->oceanBoardId,
                    'depth' => $this->getBoard()->zone,
                    'column' => letterToNumber($this->column),
                    'is_mission_launch_zone' => $this->isLaunchZone,
                ]);
        });
    }

    public function fired(): void
    {
        ray("Ocean board {$this->oceanBoardId} placement complete" . ($this->playerId ? " - player {$this->playerId} receives discovery rewards!" : ""));
        
        if ($this->playerId) {
            PlayerRewarded::fire(player_id: $this->playerId, rewards: $this->getBoard()->discovery_bonus);
        }
    }

    protected function getBoard(): DefaultOceanBoard
    {
        if ($this->board) {
            return $this->board;
        }

        $this->board = DefaultOceanBoard::findOrFail($this->oceanBoardId);

        return $this->board;
    }
}
