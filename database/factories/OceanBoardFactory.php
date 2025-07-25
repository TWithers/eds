<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OceanBoard>
 */
class OceanBoardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ocean_board_id' => $this->faker->numberBetween(1, 50),
            'zone' => $this->faker->numberBetween(1, 5),
            'depth' => $this->faker->numberBetween(1, 5),
        ];
    }

    public function seaStar(): static
    {
        return $this->state(fn (array $attributes) => [
            'ocean_board_id' => 1, // The Sea Star board ID
            'zone' => 1,
            'depth' => 1,
        ]);
    }

    public function zone(int $zone): static
    {
        return $this->state(fn (array $attributes) => [
            'zone' => $zone,
            'depth' => $zone, // Typically zone matches depth
        ]);
    }

    public function withDepth(int $depth): static
    {
        return $this->state(fn (array $attributes) => [
            'depth' => $depth,
        ]);
    }
}
