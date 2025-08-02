<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\Events\Phase1\GoalDrawn;
use App\Events\Phase1\SetbackDrawn;
use App\Events\Phase1\RoundStarted;
use App\Models\User;
use App\Models\Game;
use App\Models\GamePlayer;
use App\States\GameState;

describe('Event Integration Tests', function () {
    test('it persists events to database correctly', function () {
        // Create game and verify database persistence
        $gameEvent = GameCreated::fire(mission: 2, mode: 'co-op', max_players: 4);
        
        $game = Game::find($gameEvent->game_id);
        expect($game)->not->toBeNull()
            ->and($game->mission)->toBe(2)
            ->and($game->mode)->toBe('co-op')
            ->and($game->max_players)->toBe(4);
    });

    test('it creates player records when players join', function () {
        $gameEvent = GameCreated::fire();
        $user = User::factory()->create();
        
        PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $user->id,
            player_color: 'blue'
        );
        
        $gamePlayer = GamePlayer::where('game_id', $gameEvent->game_id)
            ->where('user_id', $user->id)
            ->first();
            
        expect($gamePlayer)->not->toBeNull()
            ->and($gamePlayer->player_color)->toBe('blue');
    });

    test('it updates game status when started', function () {
        $gameEvent = GameCreated::fire(mode: 'co-op', max_players: 2);
        $user = User::factory()->create();
        
        PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $user->id,
            player_color: 'blue'
        );
        
        $user2 = User::factory()->create();
        PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $user2->id,
            player_color: 'red'
        );
        
        GameStarted::fire(game_id: $gameEvent->game_id);
        
        $game = Game::find($gameEvent->game_id);
        expect($game->status->value)->toBe('in_progress')
            ->and($game->current_round)->toBe(1);
    });

    test('it maintains consistency between events and database', function () {
        // Setup game with events
        $gameEvent = GameCreated::fire();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        PlayerJoined::fire(game_id: $gameEvent->game_id, user_id: $user1->id, player_color: 'blue');
        PlayerJoined::fire(game_id: $gameEvent->game_id, user_id: $user2->id, player_color: 'red');
        GameStarted::fire(game_id: $gameEvent->game_id);
        
        // Advance some rounds
        RoundStarted::fire(game_id: $gameEvent->game_id);
        RoundStarted::fire(game_id: $gameEvent->game_id);
        
        // Check state consistency
        $gameState = GameState::load($gameEvent->game_id);
        $game = Game::find($gameEvent->game_id);
        
        expect($game->current_round)->toBe($gameState->current_round)
            ->and($game->current_phase->value)->toBe($gameState->turn_phase->value)
            ->and($game->status->value)->toBe($gameState->game_phase->value);
    });

    test('it can replay events correctly', function () {
        // This tests the event sourcing replay capability
        $gameEvent = GameCreated::fire();
        $user = User::factory()->create();
        
        PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $user->id,
            player_color: 'blue'
        );
        
        GameStarted::fire(game_id: $gameEvent->game_id);
        
        // Load state and verify it matches expected state from events
        $gameState = GameState::load($gameEvent->game_id);
        
        expect($gameState->player_count)->toBe(1)
            ->and($gameState->player_ids)->toContain($user->id)
            ->and($gameState->current_round)->toBe(1);
    });

    test('it fires goal and setback events correctly during rounds', function () {
        $gameEvent = GameCreated::fire(mode: 'co-op');
        $user = User::factory()->create();
        
        PlayerJoined::fire(game_id: $gameEvent->game_id, user_id: $user->id, player_color: 'blue');
        GameStarted::fire(game_id: $gameEvent->game_id);
        
        $gameState = GameState::load($gameEvent->game_id);
        
        // Round 1 should have drawn a goal
        expect($gameState->active_goals)->toHaveCount(1);
        
        // Advance to round 4 for setback
        RoundStarted::fire(game_id: $gameEvent->game_id); // Round 2
        RoundStarted::fire(game_id: $gameEvent->game_id); // Round 3
        RoundStarted::fire(game_id: $gameEvent->game_id); // Round 4
        
        $gameState = GameState::load($gameEvent->game_id);
        expect($gameState->active_setbacks)->toHaveCount(1);
    });
});