<?php

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use Illuminate\Support\Facades\Log;

describe('Solo Game Creation API', function () {
    
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    test('it creates a game via API endpoint', function () {
        Log::spy();

        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'solo'
        ]);

        $response->assertStatus(302); // Redirect to GameLoading
        
        // Verify game was created in database
        $game = Game::latest()->first();
        expect($game)->not->toBeNull()
            ->and($game->mission)->toBe(1)
            ->and($game->status->value)->toBe('setup')
            ->and($game->mode)->toBe('solo')
            ->and($game->max_players)->toBe(1);
        
        // Verify game state was created by Verbs
        $gameState = \App\States\GameState::load($game->id);
        expect($gameState)->not->toBeNull()
            ->and($gameState->game_phase->value)->toBe('setup')
            ->and($gameState->player_count)->toBe(0); // Player hasn't joined yet

        // Verify GameCreated event was logged
        Log::shouldHaveReceived('info')
            ->with('GameCreated Event Fired', \Mockery::subset([
                'game_id' => $game->id,
                'mission' => 'mission1',
                'mode' => 'solo',
                'user_id' => $this->user->id
            ]));

        // Verify redirect to loading page
        $response->assertRedirect(route('games.loading', $game));
    });

    test('it validates required fields for game creation', function () {
        $response = $this->post('/api/games', []);

        $response->assertStatus(302); // Laravel validation redirects with errors
        $response->assertSessionHasErrors(['mission', 'player_color', 'mode']);
    });

    test('it validates player color options', function () {
        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'invalid_color',
            'mode' => 'solo'
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['player_color']);
    });

    test('it validates mode options', function () {
        $response = $this->post('/api/games', [
            'mission' => 'mission1',
            'player_color' => 'purple',
            'mode' => 'invalid_mode'
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['mode']);
    });
});

describe('Solo Game Player Join API', function () {
    
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->game = Game::factory()->create([
            'status' => 'setup',
            'mode' => 'solo',
            'max_players' => 1
        ]);
        
        // Create game state via Verbs event to match real flow (use raw mission number)
        \App\Events\Setup\GameCreated::fire(
            game_id: $this->game->id,
            mission: $this->game->getOriginal('mission'), // Get raw integer, not Mission object
            mode: $this->game->mode,
            max_players: $this->game->max_players
        );
        
        $this->actingAs($this->user);
    });

    test('it allows player to join game', function () {
        Log::spy();

        $response = $this->post("/api/games/{$this->game->id}/join", [
            'player_color' => 'purple'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'game_id' => $this->game->id,
                'player_color' => 'purple',
                'message' => 'Player joined successfully'
            ]);

        // Verify player was added to database
        $player = GamePlayer::where('game_id', $this->game->id)->first();
        expect($player)->not->toBeNull()
            ->and($player->user_id)->toBe($this->user->id)
            ->and($player->player_color)->toBe('purple')
            ->and($player->turn_order)->toBe(0) // Turn order is set by GameStarted event, initially 0
            ->and($player->is_active)->toBeTrue();

        // Verify game state was updated via Verbs
        $gameState = \App\States\GameState::load($this->game->id);
        expect($gameState->player_count)->toBe(1)
            ->and($gameState->player_ids)->toContain($player->id);

        // Verify PlayerJoined event was logged
        Log::shouldHaveReceived('info')
            ->with('PlayerJoined Event Fired', \Mockery::subset([
                'game_id' => $this->game->id,
                'player_id' => $player->id,
                'user_id' => $this->user->id,
                'player_color' => 'purple'
            ]));
    });

    test('it handles player already in game', function () {
        // Create existing player
        $existingPlayer = GamePlayer::factory()->create([
            'game_id' => $this->game->id,
            'user_id' => $this->user->id,
            'player_color' => 'purple'
        ]);

        $response = $this->post("/api/games/{$this->game->id}/join", [
            'player_color' => 'purple'
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Player already in game',
                'player_id' => $existingPlayer->id
            ]);

        // Verify no duplicate player was created
        expect(GamePlayer::where('game_id', $this->game->id)->count())->toBe(1);
    });

    test('it validates player color for joining', function () {
        $response = $this->post("/api/games/{$this->game->id}/join", [
            'player_color' => 'invalid_color'
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['player_color']);
    });
});

describe('Solo Game Start API', function () {
    
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->game = Game::factory()->create([
            'status' => 'setup',
            'mode' => 'solo',
            'max_players' => 1
        ]);
        
        // Create game state and add player via Verbs events (use raw mission number)
        \App\Events\Setup\GameCreated::fire(
            game_id: $this->game->id,
            mission: $this->game->getOriginal('mission'), // Get raw integer, not Mission object
            mode: $this->game->mode,
            max_players: $this->game->max_players
        );
        
        $this->player = \App\Events\Setup\PlayerJoined::fire(
            game_id: $this->game->id,
            user_id: $this->user->id,
            player_color: 'purple'
        );
        
        $this->actingAs($this->user);
    });

    test('it starts the game', function () {
        Log::spy();

        $response = $this->post("/api/games/{$this->game->id}/start");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'game_id' => $this->game->id,
                'status' => 'playing',
                'message' => 'Game started successfully'
            ]);

        // Verify game status was updated
        $this->game->refresh();
        expect($this->game->status->value)->toBe('playing');
        
        // Verify game state was updated via Verbs
        $gameState = \App\States\GameState::load($this->game->id);
        expect($gameState->game_phase->value)->toBe('playing');

        // Verify GameStarted event was logged
        Log::shouldHaveReceived('info')
            ->with('GameStarted Event Fired', \Mockery::subset([
                'game_id' => $this->game->id,
                'player_count' => 1
            ]));
    });
});

describe('Solo Game Explore Route', function () {
    
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->game = Game::factory()->create([
            'status' => 'playing',
            'mission' => 1,
            'current_phase' => 'preparation',
            'current_round' => 1,
            'started_at' => now(),
            'game_state' => [
                'mode' => 'solo',
                'selected_mission' => 'mission1',
                'setup_complete' => true
            ]
        ]);
        $this->player = GamePlayer::factory()->create([
            'game_id' => $this->game->id,
            'user_id' => $this->user->id,
            'player_color' => 'purple',
            'research' => 5,
            'reputation' => 3
        ]);
        $this->actingAs($this->user);
    });

    test('it shows explore page with game data', function () {
        $response = $this->get("/games/{$this->game->id}/explore");

        $response->assertStatus(200)
            ->assertInertia(fn ($page) => 
                $page->component('games/Explore')
                    ->has('gameData', fn ($gameData) =>
                        $gameData->where('id', $this->game->id)
                            ->where('mission', 'mission1')
                            ->where('status', 'playing')
                            ->where('phase', 'preparation')
                            ->where('round', 1)
                            ->etc()
                    )
                    ->has('playerData', fn ($playerData) =>
                        $playerData->where('id', $this->player->id)
                            ->where('color', 'purple')
                            ->where('is_active', true)
                            ->has('resources', fn ($resources) =>
                                $resources->where('research', 5)
                                    ->where('reputation', 3)
                                    ->etc()
                            )
                            ->etc()
                    )
                    ->has('missionData')
                    ->where('mission', 'mission1')
                    ->where('playerColor', 'purple')
            );
    });

    test('it prevents access to non-player users', function () {
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser);

        $response = $this->get("/games/{$this->game->id}/explore");

        $response->assertStatus(403);
    });
});