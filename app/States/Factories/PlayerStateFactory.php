<?php

namespace App\States\Factories;

use App\Enums\PlayerTurnPhases;
use Thunk\Verbs\StateFactory;

class PlayerStateFactory extends StateFactory
{
    public function definition(): array
    {
        return [
            'player_turn_phase' => PlayerTurnPhases::Recruitment,
            'reputation' => 0,
            'inspiration' => 0,
            'coordination' => 0,
            'ingenuity' => -1, // Players start with -1 ingenuity
            'research' => 0,
            'staging_discs' => 0,
            'current_dive_token_id' => null,
            'specialists' => [],
            'journals' => [],
            'has_passed' => false,
            'activation_disc_ids' => [],
            'impact_marker_ids' => [],
            'unused_impact_tokens' => 0,
            'available_promotions' => 0,
            'available_stat_points' => 0,
            'vessels' => [
                ['ocean_board_id' => null, 'launched' => false],
                ['ocean_board_id' => null, 'launched' => false],
                ['ocean_board_id' => null, 'launched' => false],
                ['ocean_board_id' => null, 'launched' => false],
            ],
            'vessel_to_launch' => null,
        ];
    }

    public function withAttributes(array $attributes): static
    {
        return $this->state($attributes);
    }

    public function withIngenuity(int $level): static
    {
        return $this->state(['ingenuity' => $level]);
    }

    public function withReputation(int $level): static
    {
        return $this->state(['reputation' => $level]);
    }

    public function withResearch(int $amount): static
    {
        return $this->state(['research' => $amount]);
    }

    public function passed(): static
    {
        return $this->state([
            'has_passed' => true,
            'player_turn_phase' => PlayerTurnPhases::PreparationComplete,
        ]);
    }

    public function inEffort(): static
    {
        return $this->state([
            'player_turn_phase' => PlayerTurnPhases::Effort,
        ]);
    }

    public function inReassignment(): static
    {
        return $this->state([
            'player_turn_phase' => PlayerTurnPhases::Reassignment,
        ]);
    }
}