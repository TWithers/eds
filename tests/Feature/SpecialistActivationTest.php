<?php

use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
});

test('player can activate specialist in staging phase', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game and move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    // Give player some discs in staging
    $player->resources->addDiscsToStaging(3);

    // Create a specialist for testing
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Activate the specialist
    $result = $actionHandler->beginSpecialistAction($player, $specialist->id);

    // Check specialist was activated
    expect($specialist->fresh()->has_disc)->toBeTrue()
        ->and($player->fresh()->resources->discs_staging)->toBe(2) // One disc used
        ->and($result['action_state']['specialist_id'])->toBe($specialist->id)
        ->and($result['action_state']['step'])->toBe(1);

    // Check action state was stored
    $actionState = $actionHandler->getCurrentActionState($player->fresh());
    expect($actionState)->not->toBeNull()
        ->and($actionState['specialist_id'])->toBe($specialist->id);
});

test('player cannot activate specialist without discs in staging', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game and move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    // No discs in staging (default is 0)
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    expect(fn () => $actionHandler->beginSpecialistAction($player, $specialist->id))
        ->toThrow(GameException::class, 'No activation discs available in staging area');
});

test('player cannot activate already activated specialist', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game and move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Create an already activated specialist
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => true, // Already activated
        'activation_data' => [],
    ]);

    expect(fn () => $actionHandler->beginSpecialistAction($player, $specialist->id))
        ->toThrow(GameException::class, 'Specialist is already activated');
});

test('player cannot activate specialist during preparation phase', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Stay in preparation phase
    $player->resources->addDiscsToStaging(3);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    expect(fn () => $actionHandler->beginSpecialistAction($player, $specialist->id))
        ->toThrow(GameException::class, 'Can only activate specialists during staging phase');
});

test('player can cancel current action and restore state', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game and move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Activate specialist
    $actionHandler->beginSpecialistAction($player, $specialist->id);

    // Verify activation
    expect($specialist->fresh()->has_disc)->toBeTrue()
        ->and($player->fresh()->resources->discs_staging)->toBe(2);

    // Cancel action
    $cancelled = $actionHandler->cancelCurrentAction($player);

    // Verify cancellation restored state
    expect($cancelled)->toBeTrue()
        ->and($specialist->fresh()->has_disc)->toBeFalse()
        ->and($player->fresh()->resources->discs_staging)->toBe(3)
        ->and($actionHandler->getCurrentActionState($player->fresh()))->toBeNull();
});

test('vessel unlocking works when ingenuity increases', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Check initial state - only vessel 1 should be active
    $activeVessels = $player->resources->getActiveVessels();
    expect($activeVessels)->toHaveCount(1)
        ->and(array_keys($activeVessels))->toBe(['vessel_1']);

    // Increase ingenuity to 2 - should unlock vessel 2
    $player->playerAttributes->increaseAttribute('ingenuity', 1); // Now at 2

    $activeVessels = $player->fresh()->resources->getActiveVessels();
    expect($activeVessels)->toHaveCount(2)
        ->and(array_keys($activeVessels))->toContain('vessel_1', 'vessel_2');

    // Increase ingenuity to 7 - should unlock vessel 3
    $player->playerAttributes->increaseAttribute('ingenuity', 5); // Now at 7

    $activeVessels = $player->fresh()->resources->getActiveVessels();
    expect($activeVessels)->toHaveCount(3)
        ->and(array_keys($activeVessels))->toContain('vessel_1', 'vessel_2', 'vessel_3');

    // Check that vessel unlock events were logged
    $events = $game->fresh()->events->where('event_type', 'vessel_unlocked');
    expect($events)->toHaveCount(2);

    $vessel2Event = $events->where('event_data.vessel_number', 2)->first();
    $vessel3Event = $events->where('event_data.vessel_number', 3)->first();

    expect($vessel2Event)->not->toBeNull()
        ->and($vessel3Event)->not->toBeNull();
});

test('action validation works correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Create a specialist with specific actions
    $specialist = $player->specialists()->create([
        'specialist_id' => 1, // Assuming this specialist has certain actions
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Test validation - navigation should always be valid
    $canNavigate = $actionHandler->validateSpecialistAction(
        $player,
        $specialist,
        'navigate',
        'sea_star'
    );
    expect($canNavigate)->toBeTrue();

    // Test validation for action specialist cannot perform
    expect(fn () => $actionHandler->validateSpecialistAction(
        $player,
        $specialist,
        'nonexistent_action',
        'sea_star'
    ))->toThrow(GameException::class, 'Specialist cannot perform this action');

    // Test validation for board without vessel
    expect(fn () => $actionHandler->validateSpecialistAction(
        $player,
        $specialist,
        'navigate',
        'nonexistent_board'
    ))->toThrow(GameException::class, 'No vessel available on this ocean board');
});

test('action state management methods work correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $game->players()->create([
        'user_id' => $user->id,
        'player_color' => 'red',
        'turn_order' => 1,
        'is_active' => true,
        'player_data' => [],
    ]);

    // Initially no action in progress
    expect($actionHandler->hasActionInProgress($player))->toBeFalse()
        ->and($actionHandler->getCurrentActionState($player))->toBeNull();

    // Add action state manually
    $playerData = $player->player_data ?? [];
    $playerData['current_action'] = [
        'phase' => 'specialist_activation',
        'specialist_id' => 1,
        'step' => 1,
    ];
    $player->update(['player_data' => $playerData]);

    // Now should have action in progress
    expect($actionHandler->hasActionInProgress($player->fresh()))->toBeTrue()
        ->and($actionHandler->getCurrentActionState($player->fresh()))->not->toBeNull()
        ->and($actionHandler->getCurrentActionState($player->fresh())['specialist_id'])->toBe(1);
});
