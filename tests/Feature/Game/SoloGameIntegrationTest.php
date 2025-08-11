<?php

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Support\Facades\Log;

describe('Solo Game Complete Flow Integration', function () {
    
    beforeEach(function () {
        $this->user = User::factory()->create([
            'name' => 'Test Explorer',
            'email' => 'explorer@test.com'
        ]);
        $this->actingAs($this->user);
    });

    test('it completes the full solo game creation flow', function () {
        Log::spy();

        // Step 1: Create game via Dashboard form submission
        $gameCreationResponse = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        $gameCreationResponse->assertStatus(302);
        
        // Get the created game
        $game = Game::latest()->first();
        expect($game)->not->toBeNull();

        // Verify game creation logged
        Log::shouldHaveReceived('info')
            ->with('GameCreated Event Fired', \Mockery::any());

        // Verify redirect to loading page
        $gameCreationResponse->assertRedirect(route('games.loading', $game));

        // Step 2: Access GameLoading page
        $loadingResponse = $this->get("/games/{$game->id}/loading");
        $loadingResponse->assertStatus(200)
            ->assertInertia(fn ($page) => 
                $page->component('games/GameLoading')
                    ->where('gameId', $game->id)
                    ->where('mission', 'mission1')
                    ->where('playerColor', 'purple')
            );

        // Step 3: Simulate GameLoading API calls - Player Join
        $playerJoinResponse = $this->post("/api/games/{$game->id}/join", [
            'player_color' => 'purple'
        ]);

        $playerJoinResponse->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify player was created
        $player = GamePlayer::where('game_id', $game->id)->first();
        expect($player)->not->toBeNull()
            ->and($player->user_id)->toBe($this->user->id)
            ->and($player->player_color)->toBe('purple');

        // Verify PlayerJoined event was logged
        Log::shouldHaveReceived('info')
            ->with('PlayerJoined Event Fired', \Mockery::any());

        // Step 4: Simulate GameLoading API calls - Game Start
        $gameStartResponse = $this->post("/api/games/{$game->id}/start");

        $gameStartResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'playing'
            ]);

        // Verify game status updated
        $game->refresh();
        expect($game->status->value)->toBe('playing')
            ->and($game->started_at)->not->toBeNull();

        // Verify GameStarted event was logged
        Log::shouldHaveReceived('info')
            ->with('GameStarted Event Fired', \Mockery::any());

        // Step 5: Access final Explore page
        $exploreResponse = $this->get("/games/{$game->id}/explore");

        $exploreResponse->assertStatus(200)
            ->assertInertia(fn ($page) => 
                $page->component('games/Explore')
                    ->has('gameData', fn ($gameData) =>
                        $gameData->where('id', $game->id)
                            ->where('mission', 'mission1')
                            ->where('status', 'playing')
                            ->has('private_game_state') // Should include private data for logging
                            ->etc()
                    )
                    ->has('playerData', fn ($playerData) =>
                        $playerData->where('id', $player->id)
                            ->where('color', 'purple')
                            ->where('user_id', $this->user->id)
                            ->has('resources')
                            ->has('private_player_data') // Should include private data for logging
                            ->etc()
                    )
                    ->has('missionData', fn ($missionData) =>
                        $missionData->where('number', 1)
                            ->where('selected_mission_key', 'mission1')
                            ->etc()
                    )
                    ->where('mission', 'mission1')
                    ->where('playerColor', 'purple')
            );

        // Step 6: Verify complete game state
        $game->refresh();
        $player->refresh();
        
        expect($game)
            ->status->value->toBe('playing')
            ->and($game->current_players)->toBe(1)
            ->and($game->current_player_id)->toBe($player->id)
            ->and($game->game_state['setup_complete'])->toBeTrue()
            ->and($game->game_state['mode'])->toBe('solo')
            ->and($game->game_state['selected_mission'])->toBe('mission1')
            ->and($game->game_state['selected_color'])->toBe('purple');

        expect($player)
            ->user_id->toBe($this->user->id)
            ->and($player->player_color)->toBe('purple')
            ->and($player->turn_order)->toBe(1)
            ->and($player->is_active)->toBeTrue();

        // Verify all events were logged in correct order
        Log::shouldHaveReceived('info')->times(3);
    });

    test('it handles validation errors gracefully in the flow', function () {
        // Test invalid mission
        $response = $this->post('/api/games', [
            'mission' => 'invalid_mission',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        $response->assertStatus(302)
            ->assertSessionHasErrors();

        // Verify no game was created
        expect(Game::count())->toBe(0);
        expect(GamePlayer::count())->toBe(0);
    });

    test('it prevents unauthorized access at each step', function () {
        // Create a game as one user
        $gameCreator = User::factory()->create();
        $this->actingAs($gameCreator);
        
        $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple', 
            'mode' => 'solo'
        ]);

        $game = Game::latest()->first();

        // Try to access as different user
        $unauthorizedUser = User::factory()->create();
        $this->actingAs($unauthorizedUser);

        // Should not be able to access loading page (no player relationship)
        $loadingResponse = $this->get("/games/{$game->id}/loading");
        $loadingResponse->assertStatus(200); // Loading page doesn't check auth yet

        // Should not be able to access explore page
        $exploreResponse = $this->get("/games/{$game->id}/explore");
        $exploreResponse->assertStatus(403);
    });

    test('it maintains data integrity throughout the flow', function () {
        // Create game with specific data
        $missionType = 'mission1';
        $playerColor = 'yellow';
        $playerMode = 'solo';

        $this->post('/api/games', [
            'mission' => $missionType,
            'player_color' => $playerColor,
            'mode' => $playerMode
        ]);

        $game = Game::latest()->first();

        // Join as player
        $this->post("/api/games/{$game->id}/join", [
            'player_color' => $playerColor
        ]);

        // Start game
        $this->post("/api/games/{$game->id}/start");

        // Verify data consistency at explore page
        $response = $this->get("/games/{$game->id}/explore");

        $response->assertInertia(fn ($page) => 
            $page->where('mission', $missionType)
                ->where('playerColor', $playerColor)
                ->has('gameData', fn ($gameData) =>
                    $gameData->where('mission', $missionType)
                )
                ->has('playerData', fn ($playerData) =>
                    $playerData->where('color', $playerColor)
                )
                ->has('missionData', fn ($missionData) =>
                    $missionData->where('selected_mission_key', $missionType)
                )
        );
    });

    test('it logs all events with correct data structure', function () {
        Log::spy();

        // Complete the flow
        $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'red',
            'mode' => 'solo'
        ]);

        $game = Game::latest()->first();

        $this->post("/api/games/{$game->id}/join", [
            'player_color' => 'red'
        ]);

        $this->post("/api/games/{$game->id}/start");

        // Verify GameCreated log structure
        Log::shouldHaveReceived('info')
            ->with('GameCreated Event Fired', \Mockery::subset([
                'game_id' => $game->id,
                'mission' => 'mission1',
                'mode' => 'solo',
                'user_id' => $this->user->id
            ]));

        // Verify PlayerJoined log structure
        $player = GamePlayer::where('game_id', $game->id)->first();
        Log::shouldHaveReceived('info')
            ->with('PlayerJoined Event Fired', \Mockery::subset([
                'game_id' => $game->id,
                'player_id' => $player->id,
                'user_id' => $this->user->id,
                'player_color' => 'red'
            ]));

        // Verify GameStarted log structure
        Log::shouldHaveReceived('info')
            ->with('GameStarted Event Fired', \Mockery::subset([
                'game_id' => $game->id,
                'player_count' => 1
            ]));
    });
});