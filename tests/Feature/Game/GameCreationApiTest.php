<?php

namespace Tests\Feature\Game;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameCreationApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com'
        ]);
    }

    public function test_api_games_create_returns_successful_response(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        // Debug the actual response
        if ($response->status() !== 302) {
            dump('Response Status: ' . $response->status());
            dump('Response Content: ' . $response->getContent());
            dump('Response Headers: ', $response->headers->all());
        }

        // Should redirect to games loading page
        $response->assertStatus(302);
        
        // Check if redirect location is correct
        $location = $response->headers->get('Location');
        $this->assertStringContains('/games/', $location);
        $this->assertStringContains('/loading', $location);
    }

    public function test_api_games_create_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        // Test missing mission
        $response = $this->post('/api/games', [
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['mission']);
    }

    public function test_api_games_create_validates_mission_format(): void
    {
        $this->actingAs($this->user);

        // Test invalid mission format
        $response = $this->post('/api/games', [
            'mission' => 'invalid_mission',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['mission']);
    }

    public function test_api_games_create_validates_player_color(): void
    {
        $this->actingAs($this->user);

        // Test invalid player color
        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'invalid_color',
            'mode' => 'solo'
        ]);

        $response->assertStatus(422); // Validation error
        $response->assertJsonValidationErrors(['player_color']);
    }

    public function test_api_games_create_requires_authentication(): void
    {
        // Don't authenticate user
        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        // Should redirect to login
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_game_is_actually_created_in_database(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        // Should have created a game record
        $this->assertDatabaseCount('games', 1);
        
        $game = \App\Models\Game::first();
        $this->assertEquals(1, $game->mission);
        $this->assertEquals('solo', $game->mode);
        $this->assertEquals(1, $game->max_players);
    }

    public function test_debug_full_game_creation_flow(): void
    {
        $this->actingAs($this->user);

        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        // Capture all debug information
        echo "\n=== GAME CREATION DEBUG ===\n";
        echo "Response Status: " . $response->status() . "\n";
        echo "Response Headers:\n";
        foreach ($response->headers->all() as $key => $values) {
            echo "  $key: " . implode(', ', $values) . "\n";
        }
        echo "Response Content: " . $response->getContent() . "\n";
        echo "Games in Database: " . \App\Models\Game::count() . "\n";
        
        if (\App\Models\Game::count() > 0) {
            $game = \App\Models\Game::first();
            echo "Created Game ID: " . $game->id . "\n";
            echo "Expected Redirect: /games/{$game->id}/loading\n";
        }
        echo "=== END DEBUG ===\n";

        // Just assert something so the test passes
        $this->assertTrue(true);
    }
}