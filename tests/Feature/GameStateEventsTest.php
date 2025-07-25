<?php

namespace Tests\Feature;

use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GameStateEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_can_be_created()
    {
        $gameId = Str::uuid()->toString();
        $hostUserId = Str::uuid()->toString();

        GameCreated::fire(
            game_id: $gameId,
            name: 'Test Deep Sea Game',
            mission: 1,
            mode: 'competitive',
            max_players: 4,
            host_user_id: $hostUserId
        );

        $gameState = GameState::load($gameId);

        $this->assertTrue($gameState->created);
        $this->assertEquals('Test Deep Sea Game', $gameState->name);
        $this->assertEquals(1, $gameState->mission);
        $this->assertEquals('competitive', $gameState->mode);
        $this->assertEquals(4, $gameState->max_players);
        $this->assertEquals('setup', $gameState->status);
        $this->assertNotNull($gameState->join_code);
        $this->assertFalse($gameState->started);
        $this->assertIsArray($gameState->journal_deck);
        $this->assertIsArray($gameState->specialist_tray);
    }

    public function test_player_can_join_game()
    {
        $gameId = Str::uuid()->toString();
        $playerId = Str::uuid()->toString();
        $userId = Str::uuid()->toString();

        // First create the game
        GameCreated::fire(game_id: $gameId);

        // Then add a player
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $playerId,
            user_id: $userId,
            player_color: 'blue'
        );

        $gameState = GameState::load($gameId);
        $playerState = PlayerState::load($playerId);

        // Check game state
        $this->assertEquals(1, $gameState->player_count);
        $this->assertContains($playerId, $gameState->player_ids);
        $this->assertContains($playerId, $gameState->turn_order);
        $this->assertEquals($playerId, $gameState->current_player_id);

        // Check player state
        $this->assertEquals($userId, $playerState->user_id);
        $this->assertEquals($gameId, $playerState->game_id);
        $this->assertEquals('blue', $playerState->player_color);
        $this->assertEquals(1, $playerState->turn_order);
        $this->assertTrue($playerState->is_active);
        $this->assertTrue($playerState->setup_complete);
        $this->assertEquals(1, $playerState->technology); // Starting technology level
        $this->assertNotEmpty($playerState->specialist_ids); // Should have starting specialist
    }

    public function test_multiple_players_can_join_game()
    {
        $gameId = Str::uuid()->toString();
        $player1Id = Str::uuid()->toString();
        $player2Id = Str::uuid()->toString();
        $user1Id = Str::uuid()->toString();
        $user2Id = Str::uuid()->toString();

        // Create game
        GameCreated::fire(game_id: $gameId);

        // Add first player
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player1Id,
            user_id: $user1Id,
            player_color: 'red'
        );

        // Add second player
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player2Id,
            user_id: $user2Id,
            player_color: 'blue'
        );

        $gameState = GameState::load($gameId);

        $this->assertEquals(2, $gameState->player_count);
        $this->assertContains($player1Id, $gameState->player_ids);
        $this->assertContains($player2Id, $gameState->player_ids);
        $this->assertEquals([$player1Id, $player2Id], $gameState->turn_order);
        $this->assertEquals($player1Id, $gameState->current_player_id); // First player remains current
    }

    public function test_game_can_be_started()
    {
        $gameId = Str::uuid()->toString();
        $playerId = Str::uuid()->toString();
        $userId = Str::uuid()->toString();

        // Create game and add player
        GameCreated::fire(game_id: $gameId);
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $playerId,
            user_id: $userId,
            player_color: 'red'
        );

        // Start the game
        GameStarted::fire(
            game_id: $gameId,
            started_by_user_id: $userId
        );

        $gameState = GameState::load($gameId);
        $playerState = PlayerState::load($playerId);

        // Check game state
        $this->assertTrue($gameState->started);
        $this->assertEquals('playing', $gameState->status);
        $this->assertNotNull($gameState->started_at);
        $this->assertEquals(1, $gameState->current_round);
        $this->assertEquals('preparation', $gameState->current_phase);
        $this->assertEquals(0, $gameState->wave_marker_position);

        // Check player received staging discs for preparation phase
        $this->assertGreaterThan(0, $playerState->staging_discs);
    }

    public function test_cannot_join_started_game()
    {
        $this->expectException(\AssertionError::class);
        $this->expectExceptionMessage('Cannot join game that has already started');

        $gameId = Str::uuid()->toString();
        $player1Id = Str::uuid()->toString();
        $player2Id = Str::uuid()->toString();
        $user1Id = Str::uuid()->toString();
        $user2Id = Str::uuid()->toString();

        // Create game, add player, and start
        GameCreated::fire(game_id: $gameId);
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player1Id,
            user_id: $user1Id,
            player_color: 'red'
        );
        GameStarted::fire(game_id: $gameId, started_by_user_id: $user1Id);

        // Try to join after game started - should fail
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player2Id,
            user_id: $user2Id,
            player_color: 'blue'
        );
    }

    public function test_cannot_start_game_without_players()
    {
        $this->expectException(\AssertionError::class);
        $this->expectExceptionMessage('Game must have at least one player to start');

        $gameId = Str::uuid()->toString();

        GameCreated::fire(game_id: $gameId);
        GameStarted::fire(game_id: $gameId);
    }

    public function test_cannot_exceed_max_players()
    {
        $this->expectException(\AssertionError::class);
        $this->expectExceptionMessage('Game is full');

        $gameId = Str::uuid()->toString();

        // Create game with max 2 players
        GameCreated::fire(game_id: $gameId, max_players: 2);

        // Add 2 players successfully
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: Str::uuid()->toString(),
            user_id: Str::uuid()->toString(),
            player_color: 'red'
        );
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: Str::uuid()->toString(),
            user_id: Str::uuid()->toString(),
            player_color: 'blue'
        );

        // Try to add third player - should fail
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: Str::uuid()->toString(),
            user_id: Str::uuid()->toString(),
            player_color: 'yellow'
        );
    }

    public function test_cannot_use_duplicate_player_color()
    {
        $this->expectException(\AssertionError::class);
        $this->expectExceptionMessage('Player color is already taken');

        $gameId = Str::uuid()->toString();

        GameCreated::fire(game_id: $gameId);

        // Add first player with red color
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: Str::uuid()->toString(),
            user_id: Str::uuid()->toString(),
            player_color: 'red'
        );

        // Try to add second player with same color - should fail
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: Str::uuid()->toString(),
            user_id: Str::uuid()->toString(),
            player_color: 'red'
        );
    }

    public function test_game_state_helper_methods()
    {
        $gameId = Str::uuid()->toString();
        $player1Id = Str::uuid()->toString();
        $player2Id = Str::uuid()->toString();
        $user1Id = Str::uuid()->toString();
        $user2Id = Str::uuid()->toString();

        // Create game and add players
        GameCreated::fire(game_id: $gameId);
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player1Id,
            user_id: $user1Id,
            player_color: 'red'
        );
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $player2Id,
            user_id: $user2Id,
            player_color: 'blue'
        );

        $gameState = GameState::load($gameId);

        // Test helper methods
        $this->assertCount(2, $gameState->players());
        $this->assertTrue($gameState->hasPlayer($player1Id));
        $this->assertTrue($gameState->hasPlayer($player2Id));
        $this->assertFalse($gameState->hasPlayer('non-existent-id'));
        $this->assertTrue($gameState->canStart());
        $this->assertTrue($gameState->isPhase('preparation'));
        $this->assertFalse($gameState->isPhase('staging'));

        $activePlayer = $gameState->activePlayer();
        $this->assertNotNull($activePlayer);
        $this->assertEquals($player1Id, $activePlayer->id);

        $host = $gameState->getHost();
        $this->assertNotNull($host);
        $this->assertEquals($user1Id, $host->user_id);
    }

    public function test_player_state_helper_methods()
    {
        $gameId = Str::uuid()->toString();
        $playerId = Str::uuid()->toString();
        $userId = Str::uuid()->toString();

        // Create game, add player, and start
        GameCreated::fire(game_id: $gameId);
        PlayerJoined::fire(
            game_id: $gameId,
            player_id: $playerId,
            user_id: $userId,
            player_color: 'red'
        );
        GameStarted::fire(game_id: $gameId, started_by_user_id: $userId);

        $playerState = PlayerState::load($playerId);
        $gameState = GameState::load($gameId);

        // Test helper methods
        $this->assertTrue($playerState->isMyTurn($gameState));
        $this->assertGreaterThan(0, $playerState->getStagingDiscCount());
        $this->assertIsArray($playerState->specialists()->toArray());
        $this->assertIsArray($playerState->getAvailableDiveTokens());

        // Test resource management
        $playerState->addResearch(5);
        $this->assertEquals(5, $playerState->research);

        $this->assertTrue($playerState->spendResearch(3));
        $this->assertEquals(2, $playerState->research);

        $this->assertFalse($playerState->spendResearch(5)); // Not enough research
        $this->assertEquals(2, $playerState->research); // Should remain unchanged

        // Test attribute advancement
        $playerState->advanceAttribute('reputation', 2);
        $this->assertEquals(2, $playerState->reputation);
    }
}
