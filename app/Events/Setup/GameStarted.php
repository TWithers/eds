<?php

namespace App\Events\Setup;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\Events\Phase2\VesselMoved;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class GameStarted extends Event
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
        ray("Game {$this->game_id} is ready to begin - checking that we have enough players and everything is set up");
        
        // Ensure game exists and is created
        assert($state->game_phase === GamePhases::Setup, 'Game must be in the setup phase to start');

        // Ensure we have at least one player
        assert($state->player_count >= 1, 'Game must have at least one player to start');

        assert(($state->player_count === 1 && $this->game->mode === 'solo') || $state->player_count > 1, 'You must play in solo mode to play as a single player');
    }

    public function apply(GameState $state): void
    {
        ray("Game {$this->game_id} officially begins! Players are shuffled into turn order and the wave marker is positioned");
        
        // Mark game as started
        $state->game_phase = GamePhases::InProgress;

        // Initialize game progression
        $state->current_round = 1;
        $state->turn_phase = TurnPhases::Preparation;

        shuffle($state->player_ids); // Randomize player order

        // Set wave marker to first player
        $state->wave_marker_position = 1;
        $state->current_player_id = $state->player_ids[0];
    }

    public function handle(): void
    {
        ray("Turn order has been assigned to all players in game {$this->game_id}");
        
        $game = Game::with('players')->findOrFail($this->game_id);

        foreach ($this->state(GameState::class)->player_ids as $index => $playerId) {
            $player = $game->players->firstWhere('id', $playerId);
            $player->turn_order = $index; // Set turn order
            $player->save();
        }
    }

    public function fired(): void
    {
        ray("Game {$this->game_id} initialization complete - mission setup begins and all vessels move to the launch zone");
        
        $game = Game::with('players')->findOrFail($this->game_id);
        $game->mission->doSetup($game->id);

        $launchZoneBoard = $game->deploymentZone;

        if ($launchZoneBoard) {
            foreach ($this->state(GameState::class)->player_ids as $playerId) {
                $playerState = PlayerState::load($playerId);
                $firstVesselId = array_key_first($playerState->vessels);

                if ($firstVesselId) {
                    VesselMoved::fire(
                        user_id: $playerId,
                        vessel_id: $firstVesselId,
                        ocean_board_id: $launchZoneBoard->id
                    );
                }
            }
        }
    }
}
