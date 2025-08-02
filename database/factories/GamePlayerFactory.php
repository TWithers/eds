<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GamePlayer>
 */
class GamePlayerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'player_color' => $this->faker->randomElement(['red', 'purple', 'yellow', 'white']),
            'turn_order' => $this->faker->numberBetween(1, 4),
            'is_active' => true,
            'staging_discs' => 0,
            'research' => 0,
            'reputation' => 0,
            'coordination' => 0,
            'inspiration' => 0,
            'ingenuity' => -1, // Players start with -1 ingenuity
            'dive_token_id' => null,
        ];
    }

    public function withColor(string $color): static
    {
        return $this->state(fn (array $attributes) => [
            'player_color' => $color,
        ]);
    }

    public function withTurnOrder(int $order): static
    {
        return $this->state(fn (array $attributes) => [
            'turn_order' => $order,
        ]);
    }
}
