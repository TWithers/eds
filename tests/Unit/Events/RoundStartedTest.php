<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\Events\Phase1\RoundStarted;
use App\Models\User;
use App\States\GameState;
use App\States\PlayerState;
use App\Enums\TurnPhases;
use App\Enums\PlayerTurnPhases;

describe('RoundStarted Event', function () {
    beforeEach(function () {
        $this->user1 = User::factory()->create();
        $this->user2 = User::factory()->create();
        
        $this->gameEvent = GameCreated::fire(mode: 'co-op', max_players: 4);
        $this->gameId = $this->gameEvent->game_id;
        
        $this->player1Event = PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user1->id,
            player_color: 'purple'
        );
        
        $this->player2Event = PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user2->id,
            player_color: 'red'
        );
        
        GameStarted::fire(game_id: $this->gameId);
    });

    test('it increments the round number', function () {
        $gameState = GameState::load($this->gameId);
        $initialRound = $gameState->current_round;

        RoundStarted::fire(game_id: $this->gameId);

        $gameState = GameState::load($this->gameId);
        expect($gameState->current_round)->toBe($initialRound + 1);
    });

    test('it resets turn phase to preparation', function () {
        RoundStarted::fire(game_id: $this->gameId);

        $gameState = GameState::load($this->gameId);
        expect($gameState->turn_phase)->toBe(TurnPhases::Preparation);
    });

    test('it cycles wave marker through players', function () {
        $gameState = GameState::load($this->gameId);
        $playerCount = count($gameState->player_ids);
        
        // Test wave marker position for multiple rounds (game already started in round 1)
        for ($round = 2; $round <= 4; $round++) {
            RoundStarted::fire(game_id: $this->gameId);
            
            $gameState = GameState::load($this->gameId);
            $expectedPosition = ($round - 1) % $playerCount;
            
            expect($gameState->wave_marker_position)->toBe($expectedPosition)
                ->and($gameState->current_player_index)->toBe($expectedPosition)
                ->and($gameState->current_player_id)->toBe($gameState->player_ids[$expectedPosition]);
        }
    });

    test('it resets all player turn phases to recruitment', function () {
        // Simulate players being in different phases
        $player1State = PlayerState::load($this->player1Event->player_id);
        $player1State->player_turn_phase = PlayerTurnPhases::Effort;
        $player1State->has_passed = true;

        RoundStarted::fire(game_id: $this->gameId);

        $player1State = PlayerState::load($this->player1Event->player_id);
        $player2State = PlayerState::load($this->player2Event->player_id);

        expect($player1State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player1State->has_passed)->toBeFalse()
            ->and($player2State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player2State->has_passed)->toBeFalse();
    });

    test('it draws goal cards in rounds 1-3', function () {
        // Round 1 (already started by GameStarted)
        $gameState = GameState::load($this->gameId);
        $initialGoalCount = count($gameState->active_goals);
        
        // Start round 2
        RoundStarted::fire(game_id: $this->gameId);
        
        $gameState = GameState::load($this->gameId);
        expect($gameState->active_goals)->toHaveCount($initialGoalCount + 1);
        
        // Start round 3
        RoundStarted::fire(game_id: $this->gameId);
        
        $gameState = GameState::load($this->gameId);
        expect($gameState->active_goals)->toHaveCount($initialGoalCount + 2);
    });

    test('it draws setback cards in rounds 4-6 for co-op mode', function () {
        // Advance to round 4
        for ($i = 1; $i <= 3; $i++) {
            RoundStarted::fire(game_id: $this->gameId);
        }
        
        $gameState = GameState::load($this->gameId);
        $initialSetbackCount = count($gameState->active_setbacks);
        
        // Round 4 - should draw setback
        RoundStarted::fire(game_id: $this->gameId);
        
        $gameState = GameState::load($this->gameId);
        expect($gameState->active_setbacks)->toHaveCount($initialSetbackCount + 1);
    });

    test('it draws setback cards in rounds 4-7 for solo mode', function () {
        // Create solo game
        $soloGameEvent = GameCreated::fire(mode: 'solo', max_players: 1);
        $soloPlayerEvent = PlayerJoined::fire(
            game_id: $soloGameEvent->game_id,
            user_id: $this->user1->id,
            player_color: 'purple'
        );
        GameStarted::fire(game_id: $soloGameEvent->game_id);
        
        // Advance to round 6 (game already started in round 1)
        for ($i = 1; $i <= 5; $i++) {
            RoundStarted::fire(game_id: $soloGameEvent->game_id);
        }
        
        $gameState = GameState::load($soloGameEvent->game_id);
        $initialSetbackCount = count($gameState->active_setbacks);
        
        // Round 7 - should still draw setback in solo mode
        RoundStarted::fire(game_id: $soloGameEvent->game_id);
        
        $gameState = GameState::load($soloGameEvent->game_id);
        expect($gameState->active_setbacks)->toHaveCount($initialSetbackCount + 1);
    });

    test('it validates max rounds for co-op mode', function () {
        // Advance to round 6
        for ($i = 1; $i <= 5; $i++) {
            RoundStarted::fire(game_id: $this->gameId);
        }
        
        // Round 7 should fail for co-op
        expect(fn () => RoundStarted::fire(game_id: $this->gameId))
            ->toThrow(AssertionError::class, 'Cannot start round beyond maximum (6 for co-op mode)');
    });

    test('it validates max rounds for solo mode', function () {
        // Create solo game and advance to round 7
        $soloGameEvent = GameCreated::fire(mode: 'solo', max_players: 1);
        $soloPlayerEvent = PlayerJoined::fire(
            game_id: $soloGameEvent->game_id,
            user_id: $this->user1->id,
            player_color: 'purple'
        );
        GameStarted::fire(game_id: $soloGameEvent->game_id);
        
        for ($i = 1; $i <= 6; $i++) {
            RoundStarted::fire(game_id: $soloGameEvent->game_id);
        }
        
        // Round 8 should fail for solo
        expect(fn () => RoundStarted::fire(game_id: $soloGameEvent->game_id))
            ->toThrow(AssertionError::class, 'Cannot start round beyond maximum (7 for solo mode)');
    });
});