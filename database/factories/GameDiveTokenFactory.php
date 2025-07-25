<?php

namespace Database\Factories;

use App\Models\DiveToken;
use App\Models\Game;
use App\Models\OceanBoard;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\GameDiveToken>
 */
class GameDiveTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'dive_token_id' => DiveToken::factory(),
            'ocean_board_id' => OceanBoard::factory(),
            'dive_site_index' => 0,
            'is_used' => false,
            'used_by_player_id' => null,
            'used_as' => null,
        ];
    }
}
