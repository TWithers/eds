<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DiveToken>
 */
class DiveTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'image_path' => '/images/dive_token_'.$this->faker->numberBetween(1, 12).'.jpg',
            'features' => [],
            'count' => 3,
            'research_value' => $this->faker->numberBetween(2, 4),
            'additional_value' => [],
        ];
    }
}
