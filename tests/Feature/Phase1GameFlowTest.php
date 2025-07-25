<?php

use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
});

test('preparation phase starts with first player', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $user3 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');
    $player3 = $engine->addPlayer($user3, 'yellow');

    // Start preparation phase
    $engine->startPreparationPhase();

    // Should start with first player (turn order 1)
    expect($game->fresh()->current_player_id)->toBe($user1->id)
        ->and($game->fresh()->current_phase)->toBe('preparation');

    // All players should be marked as not having completed Phase 1
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(3)
        ->and($engine->hasCurrentPlayerCompletedPhase1())->toBeFalse();
});

test('players complete phase 1 in turn order', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $user3 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');
    $player3 = $engine->addPlayer($user3, 'yellow');

    $engine->startPreparationPhase();

    // Player 1 completes Phase 1
    expect($game->fresh()->current_player_id)->toBe($user1->id);
    $result1 = $actionHandler->completePreparationPhase($player1);

    expect($result1['phase_transitioned'])->toBeFalse()
        ->and($result1['next_player_id'])->toBe($user2->id)
        ->and($game->fresh()->current_player_id)->toBe($user2->id);

    // Player 2 completes Phase 1
    $result2 = $actionHandler->completePreparationPhase($player2->fresh());

    expect($result2['phase_transitioned'])->toBeFalse()
        ->and($result2['next_player_id'])->toBe($user3->id)
        ->and($game->fresh()->current_player_id)->toBe($user3->id);

    // Player 3 completes Phase 1 - should transition to staging
    $result3 = $actionHandler->completePreparationPhase($player3->fresh());

    expect($result3['phase_transitioned'])->toBeTrue()
        ->and($result3['new_phase'])->toBe('staging')
        ->and($game->fresh()->current_phase)->toBe('staging');
});

test('only current player can complete phase 1', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');

    $engine->startPreparationPhase();

    // Player 1 is current player, player 2 tries to complete
    expect($game->fresh()->current_player_id)->toBe($user1->id);

    expect(fn () => $actionHandler->completePreparationPhase($player2))
        ->toThrow(GameException::class, 'Only the current player can complete Phase 1');
});

test('player cannot complete phase 1 twice', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');

    $engine->startPreparationPhase();

    // Player 1 completes Phase 1
    $actionHandler->completePreparationPhase($player1);

    // Player 1 tries to complete again (they're no longer current player, but test the check)
    $engine->getGame()->update(['current_player_id' => $user1->id]); // Force current player for test

    expect(fn () => $actionHandler->completePreparationPhase($player1->fresh()))
        ->toThrow(GameException::class, 'Player has already completed Phase 1');
});

test('phase 1 completion tracking works correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $user3 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');
    $player3 = $engine->addPlayer($user3, 'yellow');

    $engine->startPreparationPhase();

    // Initially, all players await Phase 1
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(3);

    // Player 1 completes
    $actionHandler->completePreparationPhase($player1);
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(2);

    // Player 2 completes
    $actionHandler->completePreparationPhase($player2->fresh());
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(1);

    // Player 3 completes
    $actionHandler->completePreparationPhase($player3->fresh());
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(0);
});

test('single player game transitions immediately to staging', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $player1 = $engine->addPlayer($user1, 'red');

    $engine->startPreparationPhase();

    // Single player completes - should transition immediately
    $result = $actionHandler->completePreparationPhase($player1);

    expect($result['phase_transitioned'])->toBeTrue()
        ->and($result['new_phase'])->toBe('staging')
        ->and($game->fresh()->current_phase)->toBe('staging');
});

test('phase 1 status resets when starting new preparation phase', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');

    // Complete first preparation phase
    $engine->startPreparationPhase();
    $actionHandler->completePreparationPhase($player1);
    $actionHandler->completePreparationPhase($player2->fresh());

    expect($game->fresh()->current_phase)->toBe('staging');

    // Start new preparation phase (simulating next round)
    $engine->startPreparationPhase();

    // All players should need to complete Phase 1 again
    expect($engine->getPlayersAwaitingPhase1())->toHaveCount(2)
        ->and($engine->hasCurrentPlayerCompletedPhase1())->toBeFalse()
        ->and($game->fresh()->current_phase)->toBe('preparation');
});

test('game engine helper methods work correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');

    $engine->startPreparationPhase();

    // Test initial state
    expect($engine->hasCurrentPlayerCompletedPhase1())->toBeFalse()
        ->and($engine->getPlayersAwaitingPhase1())->toHaveCount(2);

    // Mark first player complete manually to test helper
    $engine->completePhase1ForCurrentPlayer();

    expect($engine->hasCurrentPlayerCompletedPhase1())->toBeFalse() // New current player
        ->and($engine->getPlayersAwaitingPhase1())->toHaveCount(1);
});
