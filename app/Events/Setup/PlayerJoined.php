<?php

namespace App\Events\Setup;

use App\Enums\GamePhases;
use App\Models\Game;
use App\Models\Specialist;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Attributes\Hooks\Once;
use Thunk\Verbs\Event;
use Thunk\Verbs\Facades\Verbs;

class PlayerJoined extends Event
{
    protected Game $game;

    protected Collection $players;

    protected string $teamLeaderId;

    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        public string $user_id,
        #[StateId(PlayerState::class)]
        public ?string $player_id = null,
        public string $player_color = 'red',
    ) {
        $this->player_id ??= Str::uuid7()->toString();

        $this->game = Game::findOrFail($this->game_id)->load('players');
        $this->teamLeaderId = Str::uuid7();
    }

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        ray("User {$this->user_id} wants to join game {$this->game_id} as the {$this->player_color} player - checking if there's room");

        // Ensure game exists and is created
        assert($gameState->game_phase === GamePhases::Setup, 'Game must be created before players can join');

        // Ensure game isn't full
        assert(count($gameState->player_ids) < $this->game->max_players, 'Game is full');

        assert(in_array($this->player_color, ['purple', 'red', 'white', 'yellow']), 'Invalid player color');

        // Ensure player color isn't already taken
        assert($this->game->players->pluck('player_color')->doesntContain($this->player_color), 'Player color is already taken');

        assert($this->game->players->pluck('user_id')->doesntContain($this->user_id), 'User has already joined this game');
    }

    public function applyToGameState(GameState $state): void
    {
        ray("Player {$this->player_id} is officially added to game {$this->game_id} - player count is now {$state->player_count}");

        // Add player to game
        $state->player_ids[] = $this->player_id;
        $state->player_count++;
    }

    public function applyToPlayerState(PlayerState $state): void
    {
        ray("Player {$this->player_id} receives their starting gear: one promoted specialist and their 3 vessels");

        $state->specialists[] = ['id' => $this->teamLeaderId, 'specialist_id' => 0, 'promoted' => true, 'activated' => true];
        $toLaunch = Str::uuid7()->toString();
        $state->vessels[$toLaunch] = ['ocean_board_id' => null];
        $state->vessels[Str::uuid7()->toString()] = ['ocean_board_id' => null];
        $state->vessels[Str::uuid7()->toString()] = ['ocean_board_id' => null];
        $state->vessel_to_launch = $toLaunch;
    }

    public function handle(): void
    {
        ray("User {$this->user_id} has successfully joined game {$this->game_id} as player {$this->player_id} with the {$this->player_color} pieces");

        Verbs::unlessReplaying(function () {
            $this->game->players()->create([
                'id' => $this->player_id,
                'user_id' => $this->user_id,
                'player_color' => $this->player_color,
                'turn_order' => 0,
            ]);

            Specialist::create([
                'id' => $this->teamLeaderId,
                'game_player_id' => $this->player_id,
                'specialist_id' => 0,
                'is_promoted' => true,
                'is_activated' => true,
            ]);
        });
    }
}
