<?php

namespace App\States\Factories;

use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use Thunk\Verbs\StateFactory;

class GameStateFactory extends StateFactory
{
    public function definition(): array
    {
        return [
            'game_phase' => GamePhases::Setup,
            'turn_phase' => TurnPhases::Preparation,
            'current_round' => 0,
            'current_player_index' => 0,
            'current_player_id' => null,
            'player_ids' => [],
            'player_count' => 0,
            'wave_marker_position' => 0,
            'journal_deck' => [],
            'active_journals' => [],
            'specialist_tray' => [],
            'dive_token_supply' => [],
            'active_goals' => [],
            'active_setbacks' => [],
            'goal_card_deck' => [1, 2, 3, 4, 5, 6], // All goal card IDs
            'setback_card_deck' => [1, 2, 3, 4, 5, 6], // All setback card IDs
            'ocean_board_decks' => [
                1 => [],
                2 => [],
                3 => [],
                4 => [],
                5 => [],
            ],
            'ocean_board_ids' => [],
            'drawn_items' => [],
        ];
    }

    public function inProgress(): static
    {
        return $this->state([
            'game_phase' => GamePhases::Playing,
            'current_round' => 3,
        ]);
    }

    public function withPlayers(array $playerIds): static
    {
        return $this->state([
            'player_ids' => $playerIds,
            'player_count' => count($playerIds),
            'current_player_id' => $playerIds[0] ?? null,
        ]);
    }

    public function withGoals(int $goalCount = 1): static
    {
        $goals = array_slice([1, 2, 3, 4, 5, 6], 0, $goalCount);
        
        return $this->state([
            'active_goals' => $goals,
        ]);
    }

    public function withSetbacks(int $setbackCount = 1): static
    {
        $setbacks = array_slice([1, 2, 3, 4, 5, 6], 0, $setbackCount);
        
        return $this->state([
            'active_setbacks' => $setbacks,
        ]);
    }
}