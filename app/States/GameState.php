<?php

namespace App\States;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use Illuminate\Support\Collection;
use Thunk\Verbs\State;

class GameState extends State
{
    // Game Setup & Status
    public GamePhases $game_phase = GamePhases::Creation;

    public TurnPhases $turn_phase = TurnPhases::Preparation;

    // Game Progress
    public int $current_round = 0;

    public ?string $current_player_id = null;

    public array $player_ids = [];

    public int $player_count = 0;

    public ?int $wave_marker_position = null;

    public array $journal_deck = [];

    public array $anchor_journals = [];

    public array $specialist_tray = [];

    public array $dive_token_supply = [];

    public array $goal_card_deck = [];

    public array $setback_card_deck = [];
}
