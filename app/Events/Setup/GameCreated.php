<?php

namespace App\Events\Setup;

use App\Enums\GamePhases;
use App\Models\DefaultDiveToken;
use App\Models\DefaultJournal;
use App\Models\DefaultSpecialist;
use App\Models\Game;
use App\States\GameState;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class GameCreated extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public ?string $game_id = null,
        public int $mission = 1,
        public string $mode = 'solo',
        public int $max_players = 1,
        public ?string $host_user_id = null,
    ) {
        $this->game_id ??= Str::uuid()->toString();
    }

    public function validate(GameState $state): void
    {
        // Ensure game hasn't already been created
        assert($state->game_phase === GamePhases::Creation, 'Game has already been created');

        // Validate mission number
        assert($this->mission >= 1 && $this->mission <= 10, 'Mission must be between 1 and 10');

        // Validate mode
        assert(in_array($this->mode, ['solo', 'co-op', 'competitive']), 'Invalid game mode');

        // Validate player count
        assert($this->max_players >= 1 && $this->max_players <= 4, 'Max players must be between 1 and 4');
    }

    public function apply(GameState $state): void
    {
        // Initialize game resources and setup
        $state->anchor_journals = $this->initializeAnchorJournalDeck();
        $state->journal_deck = $this->initializeJournalDeck();
        $state->specialist_tray = $this->initializeSpecialistTray();
        $state->dive_token_supply = $this->initializeDiveTokens();
        // $state->mission_goals = $this->loadMissionGoals($this->mission);
        // $state->cooperative_goals = $this->loadCooperativeGoals($this->mission);
        //
        // // Set up ocean board configuration based on mission
        // $state->ocean_board_setup = $this->loadOceanBoardSetup($this->mission);
        // $state->available_ocean_boards = $this->loadAvailableOceanBoards();
        //
        // // Initialize impact board
        // $state->impact_board_hexes = $this->initializeImpactBoard($this->mission);
    }

    public function handle(): void
    {
        Game::create([
            'id' => $this->game_id,
            'mission' => $this->mission,
            'mode' => $this->mode,
            'max_players' => $this->max_players,
        ]);
    }

    private function initializeJournalDeck(): array
    {
        return DefaultJournal::where('is_starter', false)
            ->get()
            ->shuffle()
            ->all();
    }

    private function initializeAnchorJournalDeck(): array
    {
        return DefaultJournal::where('is_starter', true)
            ->get()
            ->random(4)
            ->all();
    }

    private function initializeSpecialistTray(): array
    {
        $tray = [
            1 => collect(),
            2 => collect(),
            3 => collect(),
            4 => collect(),
            5 => collect(),
        ];

        DefaultSpecialist::where('id', '!=', 0)
            ->get()
            ->groupBy('reputation_requirement')
            ->each(function ($specialistGroup, $tier) use (&$tray) {
                $specialistGroup->each(function ($specialist) use ($tier, &$tray) {
                    for ($i = 0; $i < $specialist->game_limit; $i++) {
                        $tray[$tier]->push($specialist);
                    }
                });
            });

        foreach ($tray as $tier => $collection) {
            if ($tier === 5) {
                $collection = $collection->shuffle();
            }

            $tray[$tier] = [...$collection->split(3)->map(fn ($g) => $g->all())];
        }

        return $tray;
    }

    private function initializeDiveTokens(): array
    {
        $tokenDeck = collect();
        DefaultDiveToken::all()
            ->each(function (DefaultDiveToken $token) use ($tokenDeck) {
                for ($i = 0; $i < $token->count; $i++) {
                    $tokenDeck->push($token);
                }
            });

        return $tokenDeck->shuffle()->all();
    }
}
