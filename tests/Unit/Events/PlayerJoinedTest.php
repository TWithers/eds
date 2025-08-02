<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\PlayerJoined;
use App\Models\User;
use App\States\GameState;
use App\States\PlayerState;
use App\Enums\PlayerTurnPhases;

describe('PlayerJoined Event', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->gameEvent = GameCreated::fire(mode: 'co-op', max_players: 4);
        $this->gameId = $this->gameEvent->game_id;
    });

    test('it adds a player to the game', function () {
        $event = PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user->id,
            player_color: 'blue'
        );

        $gameState = GameState::load($this->gameId);
        $playerState = PlayerState::load($this->user->id);

        expect($gameState->player_count)->toBe(1)
            ->and($gameState->player_ids)->toContain($this->user->id)
            ->and($playerState->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($playerState->reputation)->toBe(0)
            ->and($playerState->ingenuity)->toBe(-1);
    });

    test('it prevents duplicate player colors', function () {
        PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user->id,
            player_color: 'blue'
        );

        $user2 = User::factory()->create();

        expect(fn () => PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $user2->id,
            player_color: 'blue'
        ))->toThrow(AssertionError::class, 'Color blue is already taken');
    });

    test('it prevents exceeding max players', function () {
        $gameEvent = GameCreated::fire(mode: 'solo', max_players: 1);
        
        PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $this->user->id,
            player_color: 'blue'
        );

        $user2 = User::factory()->create();

        expect(fn () => PlayerJoined::fire(
            game_id: $gameEvent->game_id,
            user_id: $user2->id,
            player_color: 'red'
        ))->toThrow(AssertionError::class, 'Game is full');
    });

    test('it prevents same user joining twice', function () {
        PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user->id,
            player_color: 'blue'
        );

        expect(fn () => PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user->id,
            player_color: 'red'
        ))->toThrow(AssertionError::class, 'User has already joined this game');
    });

    test('it initializes player with correct starting resources', function () {
        PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $this->user->id,
            player_color: 'blue'
        );

        $playerState = PlayerState::load($this->user->id);

        expect($playerState->reputation)->toBe(0)
            ->and($playerState->inspiration)->toBe(0)
            ->and($playerState->coordination)->toBe(0)
            ->and($playerState->ingenuity)->toBe(-1)
            ->and($playerState->research)->toBe(0)
            ->and($playerState->staging_discs)->toBe(0)
            ->and($playerState->has_passed)->toBeFalse()
            ->and($playerState->vessels)->toHaveCount(4); // Default vessel count
    });
});