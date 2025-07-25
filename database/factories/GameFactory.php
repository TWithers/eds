<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mission' => 1, // Default to Mission 1
            'current_players' => 1,
            'status' => 'setup',
            'current_round' => 1,
            'current_phase' => 'preparation',
            'current_player_id' => null,
        ];
    }

    public function playing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'playing',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'current_round' => 6,
        ]);
    }

    public function solo(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_players' => 1,
        ]);
    }

    public function multiplayer(int $playerCount = 4): static
    {
        return $this->state(fn (array $attributes) => [
            'current_players' => $playerCount,
        ]);
    }
}
