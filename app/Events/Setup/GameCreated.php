<?php

namespace App\Events\Setup;

use App\Enums\GamePhases;
use App\Models\DefaultDiveToken;
use App\Models\DefaultGoalCard;
use App\Models\DefaultJournal;
use App\Models\DefaultOceanBoard;
use App\Models\DefaultSetBackCard;
use App\Models\DefaultSpecialist;
use App\Models\Game;
use App\States\GameState;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;
use Thunk\Verbs\Facades\Verbs;

class GameCreated extends Event
{
    public function __construct(
        #[StateId(GameState::class)]
        public ?string $game_id = null,
        public int $mission = 1,
        public string $mode = 'solo',
        public int $max_players = 1,
        public ?string $host_user_id = null,
        public ?array $journal_deck = null,
        public ?array $specialist_tray = null,
        public ?array $dive_token_supply = null,
        public ?array $ocean_board_decks = null,
        public ?array $goal_deck = null,
        public ?array $setback_deck = null,
    ) {
        $this->game_id ??= Str::uuid7()->toString();
        $this->journal_deck ??= static::initializeJournalDeck();
        $this->specialist_tray ??= static::initializeSpecialistTray();
        $this->dive_token_supply ??= static::initializeDiveTokens();
        $this->ocean_board_decks ??= static::initializeOceanBoardDecks();
        $this->goal_deck ??= static::initializeGoalDeck();
        $this->setback_deck ??= static::initializeSetbackDeck();
    }

    public function validate(GameState $state): void
    {
        ray("A new {$this->mode} game is being created for mission {$this->mission} with room for {$this->max_players} players");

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
        ray("Game {$this->game_id} springs to life! The ocean decks are shuffled, specialists take their positions, and 4 active journals await discovery");

        // Initialize game resources and setup
        $state->game_phase = GamePhases::Setup;
        $state->journal_deck = $this->journal_deck;
        $state->active_journals = $state->drawFromDeck('journal_deck', 4); // Draw 4 active journals
        $state->specialist_tray = $this->specialist_tray;
        $state->dive_token_supply = $this->dive_token_supply;
        $state->ocean_board_decks = $this->ocean_board_decks;
        $state->goal_card_deck = $this->goal_deck;
        $state->setback_card_deck = $this->setback_deck;
    }

    public function handle(): void
    {
        ray("Game {$this->game_id} has been officially registered in the database and is ready for players to join");

        Verbs::unlessReplaying(function () {
            Game::create([
                'id' => $this->game_id,
                'mission' => $this->mission,
                'mode' => $this->mode,
                'max_players' => $this->max_players,
            ]);
        });
    }

    public static function initializeJournalDeck(): array
    {
        return array_merge(
            static::initializeAnchorJournalDeck(),
            DefaultJournal::where('is_starter', false)
                ->pluck('id')
                ->shuffle()
                ->all()
        );
    }

    public static function initializeAnchorJournalDeck(): array
    {
        return DefaultJournal::where('is_starter', true)
            ->select('id')
            ->pluck('id')
            ->random(4)
            ->all();
    }

    public static function initializeSpecialistTray(): array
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
                        $tray[$tier]->push($specialist->id);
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

    public static function initializeDiveTokens(): array
    {
        $tokenDeck = collect();
        DefaultDiveToken::all()
            ->each(function (DefaultDiveToken $token) use ($tokenDeck) {
                for ($i = 0; $i < $token->count; $i++) {
                    $tokenDeck->push($token->id);
                }
            });

        return $tokenDeck->shuffle()->all();
    }

    public static function initializeOceanBoardDecks(): array
    {
        $decks = [];
        for ($i = 1; $i <= 5; $i++) {
            $decks[$i] = DefaultOceanBoard::where('board_type', '!=', 'starting')
                ->where('zone', $i)
                ->pluck('id')
                ->shuffle()
                ->all();
        }

        return $decks;
    }

    public static function initializeGoalDeck(): array
    {
        return DefaultGoalCard::all()
            ->pluck('id')
            ->shuffle()
            ->all();
    }

    public static function initializeSetbackDeck(): array
    {
        return DefaultSetBackCard::all()
            ->pluck('id')
            ->shuffle()
            ->all();
    }
}
