<?php

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Enums\GamePhases;
use App\Enums\TurnPhases;

describe('Game Model', function () {
    test('it creates a game with default attributes', function () {
        $game = Game::factory()->create();
        
        expect($game->id)->toBeString()
            ->and($game->mission)->toBeInt()
            ->and($game->mode)->toBeString()
            ->and($game->max_players)->toBeInt()
            ->and($game->status)->toBeInstanceOf(GamePhases::class)
            ->and($game->current_phase)->toBeInstanceOf(TurnPhases::class);
    });

    test('it has players relationship', function () {
        $game = Game::factory()->create();
        $user = User::factory()->create();
        
        GamePlayer::factory()->create([
            'game_id' => $game->id,
            'user_id' => $user->id,
        ]);
        
        expect($game->players)->toHaveCount(1)
            ->and($game->players->first())->toBeInstanceOf(GamePlayer::class);
    });

    test('it casts status to GamePhases enum', function () {
        $game = Game::factory()->create(['status' => 'creation']);
        
        expect($game->status)->toBe(GamePhases::Creation);
    });

    test('it casts current_phase to TurnPhases enum', function () {
        $game = Game::factory()->create(['current_phase' => 'preparation']);
        
        expect($game->current_phase)->toBe(TurnPhases::Preparation);
    });

    test('it validates game modes', function () {
        $validModes = ['solo', 'co-op', 'competitive'];
        
        foreach ($validModes as $mode) {
            $game = Game::factory()->create(['mode' => $mode]);
            expect($game->mode)->toBe($mode);
        }
    });

    test('it has mission attribute accessor', function () {
        $game = Game::factory()->create(['mission' => 5]);
        
        expect($game->mission)->toBeObject() // Should return mission class instance
            ->and(get_class($game->mission))->toContain('Mission5');
    });

    test('it tracks current round progress', function () {
        $game = Game::factory()->create([
            'current_round' => 3,
            'status' => 'in_progress'
        ]);
        
        expect($game->current_round)->toBe(3)
            ->and($game->status)->toBe(GamePhases::InProgress);
    });
});