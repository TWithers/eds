<?php

namespace App\Events\Setup;

use App\Enums\GamePhases;
use App\States\GameState;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class GameCreated extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public ?string $game_id = null,
        public string $name = 'New Deep Sea Game',
        public int $mission = 1,
        public string $mode = 'competitive',
        public int $max_players = 4,
        public ?string $host_user_id = null,
    ) {
        $this->game_id = $this->game_id ?? Str::uuid()->toString();
    }

    public function validate(GameState $state): void
    {
        // Ensure game hasn't already been created
        assert($state->game_phase === GamePhases::Creation, 'Game has already been created');

        // Validate mission number
        assert($this->mission >= 1 && $this->mission <= 10, 'Mission must be between 1 and 10');

        // Validate mode
        assert(in_array($this->mode, ['solo', 'competitive', 'cooperative']), 'Invalid game mode');

        // Validate player count
        assert($this->max_players >= 1 && $this->max_players <= 4, 'Max players must be between 1 and 4');
    }

    public function apply(GameState $state): void
    {
        $state->game_phase = true;
        $state->name = $this->name;
        $state->mission = $this->mission;
        $state->mode = $this->mode;
        $state->max_players = $this->max_players;
        $state->status = 'setup';
        $state->join_code = $this->generateJoinCode();

        // Initialize game resources and setup
        $state->journal_deck = $this->initializeJournalDeck();
        $state->anchor_journal_deck = $this->initializeAnchorJournalDeck();
        $state->specialist_tray = $this->initializeSpecialistTray();
        $state->dive_token_supply = $this->initializeDiveTokens();
        $state->mission_goals = $this->loadMissionGoals($this->mission);
        $state->cooperative_goals = $this->loadCooperativeGoals($this->mission);

        // Set up ocean board configuration based on mission
        $state->ocean_board_setup = $this->loadOceanBoardSetup($this->mission);
        $state->available_ocean_boards = $this->loadAvailableOceanBoards();

        // Initialize impact board
        $state->impact_board_hexes = $this->initializeImpactBoard($this->mission);
    }

    private function generateJoinCode(): string
    {
        // Generate a 6-character alphanumeric join code
        return strtoupper(Str::random(6));
    }

    private function initializeJournalDeck(): array
    {
        // Load regular journals from data file
        $journalsPath = resource_path('data/journals.json');
        if (file_exists($journalsPath)) {
            $journals = json_decode(file_get_contents($journalsPath), true) ?? [];

            return array_filter($journals, fn ($journal) => ($journal['type'] ?? null) === 'regular');
        }

        return [];
    }

    private function initializeAnchorJournalDeck(): array
    {
        // Load anchor journals from data file
        $journalsPath = resource_path('data/journals.json');
        if (file_exists($journalsPath)) {
            $journals = json_decode(file_get_contents($journalsPath), true) ?? [];

            return array_filter($journals, fn ($journal) => ($journal['type'] ?? null) === 'anchor');
        }

        return [];
    }

    private function initializeSpecialistTray(): array
    {
        // Load specialists organized by tier
        $specialistsPath = resource_path('data/specialist-tray.json');
        if (file_exists($specialistsPath)) {
            return json_decode(file_get_contents($specialistsPath), true) ?? [
                'tier_1' => [],
                'tier_2' => [],
                'tier_3' => [],
                'tier_4' => [],
                'tier_5' => [],
            ];
        }

        return [
            'tier_1' => [],
            'tier_2' => [],
            'tier_3' => [],
            'tier_4' => [],
            'tier_5' => [],
        ];
    }

    private function initializeDiveTokens(): array
    {
        // Load dive tokens from data file
        $tokensPath = resource_path('data/dive-tokens.json');
        if (file_exists($tokensPath)) {
            return json_decode(file_get_contents($tokensPath), true) ?? [];
        }

        return [];
    }

    private function loadMissionGoals(int $mission): array
    {
        // Load mission-specific goals
        $missionsPath = resource_path('data/missions.json');
        if (file_exists($missionsPath)) {
            $missions = json_decode(file_get_contents($missionsPath), true) ?? [];
            $missionData = collect($missions)->firstWhere('id', $mission);

            return $missionData['goals'] ?? [];
        }

        return [];
    }

    private function loadCooperativeGoals(int $mission): array
    {
        // Load cooperative goals for this mission
        $missionsPath = resource_path('data/missions.json');
        if (file_exists($missionsPath)) {
            $missions = json_decode(file_get_contents($missionsPath), true) ?? [];
            $missionData = collect($missions)->firstWhere('id', $mission);

            return $missionData['cooperative_goals'] ?? [];
        }

        return [];
    }

    private function loadOceanBoardSetup(int $mission): array
    {
        // Load ocean board setup for this mission
        $missionsPath = resource_path('data/missions.json');
        if (file_exists($missionsPath)) {
            $missions = json_decode(file_get_contents($missionsPath), true) ?? [];
            $missionData = collect($missions)->firstWhere('id', $mission);

            return $missionData['setup']['ocean_boards'] ?? [];
        }

        return [];
    }

    private function loadAvailableOceanBoards(): array
    {
        // Load all available ocean boards
        $boardsPath = resource_path('data/ocean-boards.json');
        if (file_exists($boardsPath)) {
            return json_decode(file_get_contents($boardsPath), true) ?? [];
        }

        return [];
    }

    private function initializeImpactBoard(int $mission): array
    {
        // Load impact board configuration for this mission
        $impactBoardPath = resource_path("data/missions/mission-{$mission}-impact-board.json");
        if (file_exists($impactBoardPath)) {
            $impactBoard = json_decode(file_get_contents($impactBoardPath), true) ?? [];

            return $impactBoard['hexes'] ?? [];
        }

        return [];
    }
}
