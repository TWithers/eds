<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\Models\User;
use App\States\GameState;
use App\States\PlayerState;
use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\Enums\PlayerTurnPhases;

describe('GameStarted Event', function () {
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
    });

    test('it starts the game with multiple players', function () {
        GameStarted::fire(game_id: $this->gameId);

        $gameState = GameState::load($this->gameId);

        expect($gameState->game_phase)->toBe(GamePhases::Playing)
            ->and($gameState->current_round)->toBe(1) // RoundStarted increments from 0 to 1
            ->and($gameState->turn_phase)->toBe(TurnPhases::Preparation)
            ->and($gameState->wave_marker_position)->toBe(0)
            ->and($gameState->current_player_id)->toBeIn($gameState->player_ids);
    });

    test('it shuffles player order', function () {
        // We can't reliably test randomness, but we can ensure the array is valid
        GameStarted::fire(game_id: $this->gameId);

        $gameState = GameState::load($this->gameId);

        expect($gameState->player_ids)->toHaveCount(2)
            ->and($gameState->player_ids)->toContain($this->player1Event->player_id)
            ->and($gameState->player_ids)->toContain($this->player2Event->player_id);
    });

    test('it resets all players to recruitment phase via RoundStarted', function () {
        GameStarted::fire(game_id: $this->gameId);

        $player1State = PlayerState::load($this->player1Event->player_id);
        $player2State = PlayerState::load($this->player2Event->player_id);

        expect($player1State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player1State->has_passed)->toBeFalse()
            ->and($player2State->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($player2State->has_passed)->toBeFalse();
    });

    test('it validates game must be in setup phase', function () {
        GameStarted::fire(game_id: $this->gameId);

        expect(fn () => GameStarted::fire(game_id: $this->gameId))
            ->toThrow(AssertionError::class, 'Game must be in the setup phase to start');
    });

    test('it validates minimum player count for non-solo games', function () {
        $soloGameEvent = GameCreated::fire(mode: 'co-op', max_players: 4);
        
        expect(fn () => GameStarted::fire(game_id: $soloGameEvent->game_id))
            ->toThrow(AssertionError::class, 'Game must have at least one player to start');
    });

    test('it allows solo games with one player', function () {
        $soloGameEvent = GameCreated::fire(mode: 'solo', max_players: 1);
        
        PlayerJoined::fire(
            game_id: $soloGameEvent->game_id,
            user_id: $this->user1->id,
            player_color: 'purple'
        );

        GameStarted::fire(game_id: $soloGameEvent->game_id);
        
        // Should complete without errors
        expect(true)->toBeTrue();
    });

    test('it awards initial ingenuity to all players', function () {
        // Players start with -1 ingenuity, GameStarted should award +1
        GameStarted::fire(game_id: $this->gameId);

        $player1State = PlayerState::load($this->player1Event->player_id);
        $player2State = PlayerState::load($this->player2Event->player_id);

        expect($player1State->ingenuity)->toBe(0) // -1 + 1
            ->and($player2State->ingenuity)->toBe(0);
    });
});