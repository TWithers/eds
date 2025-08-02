<?php

namespace App\States;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\States\Factories\GameStateFactory;
use Thunk\Verbs\State;

class GameState extends State
{
    // Game Setup & Status
    public GamePhases $game_phase = GamePhases::Creation;

    public TurnPhases $turn_phase = TurnPhases::Preparation;

    // Game Progress
    public int $current_round = 0;

    public int $current_player_index = 0;

    public ?string $current_player_id = null;

    public array $player_ids = [];

    public int $player_count = 0;

    public ?int $wave_marker_position = 0;

    public array $journal_deck = [];

    public array $active_journals = [];

    public array $specialist_tray = [];

    public array $dive_token_supply = [];

    public array $active_goals = [];

    public array $active_setbacks = [];

    public array $goal_card_deck = [];

    public array $setback_card_deck = [];

    public array $ocean_board_decks = [];

    public array $ocean_board_ids = [];

    public array $drawn_items = [];

    public static function newFactory(): GameStateFactory
    {
        return new GameStateFactory();
    }

    public function drawFromDeck(string $deckName, int $count = 1): array
    {
        $deck = data_get($this, $deckName);
        if (! $deck || count($deck) < $count) {
            throw new \Exception("Not enough cards in {$deckName} to draw {$count}");
        }

        $drawn = array_splice($deck, 0, $count);

        data_set($this, $deckName, $deck);

        return $drawn;
    }

    public function getAvailableSpecialists(): array
    {
        $specialists = [];
        foreach ($this->specialist_tray as $tier => $trays) {
            foreach ($trays as $tray) {
                if (count($tray) > 0) {
                    $specialists[] = $tray[0];
                }
            }
        }

        return $specialists;
    }
}
