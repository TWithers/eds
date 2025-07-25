<?php

namespace App\Events\Setup;

use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class PlayerJoined extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        #[StateId(PlayerState::class)]
        public ?string $player_id,
        public string $user_id,
        public string $player_color = 'red',
    ) {
        $this->player_id = $this->player_id ?? Str::uuid()->toString();
    }

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        // Ensure game exists and is created
        assert($gameState->created, 'Game must be created before players can join');

        // Ensure game hasn't started yet
        assert(! $gameState->started, 'Cannot join game that has already started');

        // Ensure game isn't full
        assert($gameState->player_count < $gameState->max_players, 'Game is full');

        // Ensure player color isn't already taken
        $existingColors = collect($gameState->player_ids)
            ->map(fn ($playerId) => PlayerState::load($playerId)->player_color)
            ->toArray();
        assert(! in_array($this->player_color, $existingColors), 'Player color is already taken');

        // Ensure user hasn't already joined this game
        $existingUsers = collect($gameState->player_ids)
            ->map(fn ($playerId) => PlayerState::load($playerId)->user_id)
            ->toArray();
        assert(! in_array($this->user_id, $existingUsers), 'User has already joined this game');
    }

    public function applyToGameState(GameState $state): void
    {
        // Add player to game
        $state->player_ids[] = $this->player_id;
        $state->player_count++;
        $state->turn_order[] = $this->player_id;

        // Set first player as current player (for turn order purposes)
        if ($state->player_count === 1) {
            $state->current_player_id = $this->player_id;
        }
    }

    public function applyToPlayerState(PlayerState $state): void
    {
        // Set up player identity
        $state->user_id = $this->user_id;
        $state->game_id = $this->game_id;
        $state->player_color = $this->player_color;
        $state->turn_order = GameState::load($this->game_id)->player_count; // Current position
        $state->is_active = true;

        // Initialize player attributes (starting values)
        $state->reputation = 0;
        $state->inspiration = 0;
        $state->coordination = 0;
        $state->ingenuity = 0;
        $state->technology = 1; // Start at technology level 1

        // Initialize resources
        $state->research = 0;
        $state->staging_discs = 0; // Will be awarded during preparation phase
        $state->discs_on_board = 0;
        $state->impact_points = 0;

        // Initialize vessels (all start at launch board)
        $state->vessels = [
            'vessel_1' => ['ocean_board_id' => null, 'zone' => 1, 'can_move' => true],
            'vessel_2' => ['ocean_board_id' => null, 'zone' => 1, 'can_move' => true],
            'vessel_3' => ['ocean_board_id' => null, 'zone' => 1, 'can_move' => true],
        ];

        // Initialize empty collections
        $state->dive_tokens = [];
        $state->specialist_ids = [];
        $state->published_journal_ids = [];
        $state->conservation_sites = [];
        $state->impact_markers = [];
        $state->ocean_board_discs = [];
        $state->sonar_progress = [];
        $state->journal_sites_claimed = [];

        // Initialize turn state
        $state->has_passed = false;
        $state->available_actions = [];
        $state->completed_actions = [];
        $state->staging_specialists = [];
        $state->staged_actions = [];

        // Give starting specialist (Team Leader)
        $state->specialist_ids[] = $this->getStartingSpecialist();

        // Mark setup as complete
        $state->setup_complete = true;
    }

    private function getStartingSpecialist(): string
    {
        // Each player gets a Team Leader specialist as their starting specialist
        // This would typically be loaded from game data
        return 'team-leader-'.Str::random(8);
    }
}
