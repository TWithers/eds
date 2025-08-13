<?php

namespace Tests\Feature\Game;

use App\Models\Game;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OceanMapRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_ocean_map_loads_with_mission_data(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Create a game with mission 1
        $game = Game::factory()->create([
            'mission' => 1,
            'mode' => 'solo',
            'max_players' => 1
        ]);

        $response = $this->get("/games/{$game->id}/loading");

        $response->assertStatus(200);
        
        // Check that we're rendering the OceanMap component
        $response->assertInertia(fn ($page) => $page
            ->component('games/OceanMap')
            ->has('gameId')
            ->has('mission')
            ->has('startingBoards')
            ->where('gameId', $game->id)
            ->where('mission.id', 1)
            ->where('mission.name', 'The Call of the Ocean')
        );
    }

    public function test_ocean_map_has_starting_boards(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Create a game with mission 1
        $game = Game::factory()->create([
            'mission' => 1,
            'mode' => 'solo',
            'max_players' => 1
        ]);

        $response = $this->get("/games/{$game->id}/loading");

        $response->assertStatus(200);
        
        // Check that starting boards are provided
        $response->assertInertia(fn ($page) => $page
            ->has('startingBoards')
            ->where(function($startingBoards) {
                return is_array($startingBoards) && count($startingBoards) > 0;
            }, 'startingBoards')
        );
        
        // Debug the starting boards structure
        $props = $response->viewData('page')['props'];
        echo "\n=== Starting Boards Debug ===\n";
        echo "Count: " . count($props['startingBoards']) . "\n";
        
        foreach ($props['startingBoards'] as $i => $board) {
            echo "Board {$i}: " . $board['board']['name'] . " at " . $board['position']['column'] . $board['position']['zone'] . "\n";
        }
    }

    public function test_ocean_map_returns_404_for_invalid_mission(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Create a game with invalid mission
        $game = Game::factory()->create([
            'mission' => 999, // Invalid mission ID
            'mode' => 'solo',
            'max_players' => 1
        ]);

        $response = $this->get("/games/{$game->id}/loading");

        $response->assertStatus(404);
    }
}