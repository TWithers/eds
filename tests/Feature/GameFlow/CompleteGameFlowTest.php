<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\Events\Phase1\RoundStarted;
use App\Models\User;
use App\States\GameState;
use App\States\PlayerState;
use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\Enums\PlayerTurnPhases;

describe('Complete Game Flow', function () {
    test('it can run a complete 2-player co-op game setup and first round', function () {
        // Create game
        $gameEvent = GameCreated::fire(mode: 'co-op', max_players: 4);
        $gameId = $gameEvent->game_id;
        
        // Add players
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $player1Event = PlayerJoined::fire(
            game_id: $gameId,
            user_id: $user1->id,
            player_color: 'purple'
        );
        
        $player2Event = PlayerJoined::fire(
            game_id: $gameId,
            user_id: $user2->id,
            player_color: 'red'
        );
        
        // Start game (this triggers RoundStarted automatically)
        GameStarted::fire(game_id: $gameId);
        
        // Verify game state
        $gameState = GameState::load($gameId);
        $player1State = PlayerState::load($player1Event->player_id);
        $player2State = PlayerState::load($player2Event->player_id);
        
        expect($gameState->game_phase)->toBe(GamePhases::Playing)
            ->and($gameState->current_round)->toBe(1)
            ->and($gameState->turn_phase)->toBe(TurnPhases::Preparation)
            ->and($gameState->player_count)->toBe(2)
            ->and($gameState->wave_marker_position)->toBe(0)
            ->and($gameState->active_goals)->toHaveCount(1); // One goal drawn in round 1
        
        // Verify players are ready
        expect($player1State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player1State->has_passed)->toBeFalse()
            ->and($player1State->ingenuity)->toBe(0) // Started at -1, got +1 from GameStarted
            ->and($player2State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player2State->has_passed)->toBeFalse()
            ->and($player2State->ingenuity)->toBe(0);
    });

    test('it can advance through multiple rounds correctly', function () {
        // Setup complete game
        $gameEvent = GameCreated::fire(mode: 'co-op', max_players: 2);
        $gameId = $gameEvent->game_id;
        
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        PlayerJoined::fire(game_id: $gameId, user_id: $user1->id, player_color: 'purple');
        PlayerJoined::fire(game_id: $gameId, user_id: $user2->id, player_color: 'red');
        
        GameStarted::fire(game_id: $gameId);
        
        // Advance through rounds 2 and 3 (goal rounds)
        RoundStarted::fire(game_id: $gameId);
        RoundStarted::fire(game_id: $gameId);
        
        $gameState = GameState::load($gameId);
        expect($gameState->current_round)->toBe(3)
            ->and($gameState->active_goals)->toHaveCount(3); // Three goals drawn
        
        // Advance to round 4 (setback round)
        RoundStarted::fire(game_id: $gameId);
        
        $gameState = GameState::load($gameId);
        expect($gameState->current_round)->toBe(4)
            ->and($gameState->active_setbacks)->toHaveCount(1); // First setback drawn
    });

    test('it handles wave marker rotation correctly', function () {
        // Setup 3-player game
        $gameEvent = GameCreated::fire(mode: 'co-op', max_players: 3);
        $gameId = $gameEvent->game_id;
        
        $users = [];
        $colors = ['purple', 'red', 'white'];
        
        for ($i = 0; $i < 3; $i++) {
            $users[$i] = User::factory()->create();
            PlayerJoined::fire(
                game_id: $gameId,
                user_id: $users[$i]->id,
                player_color: $colors[$i]
            );
        }
        
        GameStarted::fire(game_id: $gameId);
        
        // Track wave marker through multiple rounds
        $gameState = GameState::load($gameId);
        $round1Position = $gameState->wave_marker_position;
        
        RoundStarted::fire(game_id: $gameId);
        $gameState = GameState::load($gameId);
        $round2Position = $gameState->wave_marker_position;
        
        RoundStarted::fire(game_id: $gameId);
        $gameState = GameState::load($gameId);
        $round3Position = $gameState->wave_marker_position;
        
        RoundStarted::fire(game_id: $gameId);
        $gameState = GameState::load($gameId);
        $round4Position = $gameState->wave_marker_position;
        
        // Wave marker should cycle through players
        expect($round1Position)->toBe(0) // Round 1 starts with player 0
            ->and($round2Position)->toBe(1) // Round 2 starts with player 1
            ->and($round3Position)->toBe(2) // Round 3 starts with player 2
            ->and($round4Position)->toBe(0); // Round 4 cycles back to player 0
    });

    test('it prevents invalid game operations', function () {
        $gameEvent = GameCreated::fire();
        $gameId = $gameEvent->game_id;
        
        // Cannot start game without players
        expect(fn () => GameStarted::fire(game_id: $gameId))
            ->toThrow(AssertionError::class);
        
        // Add player and start game
        $user = User::factory()->create();
        PlayerJoined::fire(game_id: $gameId, user_id: $user->id, player_color: 'purple');
        
        // Cannot join after starting (would need different validation)
        GameStarted::fire(game_id: $gameId);
        
        $user2 = User::factory()->create();
        expect(fn () => PlayerJoined::fire(
            game_id: $gameId,
            user_id: $user2->id,
            player_color: 'red'
        ))->toThrow(AssertionError::class, 'Game must be created before players can join');
    });
});