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
            'mission' => 1, // Default to mission 1 to avoid missing mission class issues
            'mode' => 'co-op',
            'max_players' => 4,
            'status' => 'setup',
            'current_round' => 0,
            'current_phase' => 'preparation',
        ];
    }

    public function playing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'playing',
            'current_round' => $this->faker->numberBetween(1, 6),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'current_round' => 6,
            'ended_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    public function solo(): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => 'solo',
            'max_players' => 1,
        ]);
    }

    public function coop(int $maxPlayers = 4): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => 'co-op',
            'max_players' => $maxPlayers,
        ]);
    }

    public function competitive(int $maxPlayers = 4): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => 'competitive',
            'max_players' => $maxPlayers,
        ]);
    }
}
