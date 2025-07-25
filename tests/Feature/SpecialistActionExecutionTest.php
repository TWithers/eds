<?php

use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
});

test('player can execute specialist action after activation', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game and move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Create a specialist for testing
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Activate the specialist first
    $actionHandler->beginSpecialistAction($player, $specialist->id);

    // Execute a navigation action
    $result = $actionHandler->executeSpecialistAction(
        $player,
        'navigate',
        'sea_star',
        ['target_board' => 'volcanic_island']
    );

    // Check action was executed
    expect($result['action_completed'])->toBeTrue()
        ->and($result['action_type'])->toBe('navigate')
        ->and($result['board_name'])->toBe('The Sea Star')
        ->and($result['result'])->toHaveKey('action', 'navigate');

    // Check action state was updated
    $actionState = $actionHandler->getCurrentActionState($player->fresh());
    expect($actionState['step'])->toBe(3)
        ->and($actionState['action_type'])->toBe('navigate')
        ->and($actionState['board_key'])->toBe('sea_star');
});

test('player cannot execute action without specialist activation', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();
    $engine->startStagingPhase();

    // Try to execute action without activating specialist first
    expect(fn () => $actionHandler->executeSpecialistAction(
        $player,
        'navigate',
        'sea_star'
    ))->toThrow(GameException::class, 'No specialist activation in progress');
});

test('player can complete action after execution', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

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

    // Full action flow: activate -> execute -> complete
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star');

    $completion = $actionHandler->completeCurrentAction($player);

    expect($completion['action_completed'])->toBeTrue()
        ->and($completion['action_type'])->toBe('navigate')
        ->and($actionHandler->getCurrentActionState($player->fresh()))->toBeNull();
});

test('action validation works for different action types', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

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

    // Test different action types
    $actionTypes = ['navigate', 'dive', 'research', 'sonar', 'conservation'];

    foreach ($actionTypes as $actionType) {
        // Cancel previous action if any
        $actionHandler->cancelCurrentAction($player);

        // Reactivate specialist
        $actionHandler->beginSpecialistAction($player, $specialist->id);

        // Try to execute the action (may fail validation but should not crash)
        try {
            $result = $actionHandler->executeSpecialistAction($player, $actionType, 'sea_star');
            expect($result['action_type'])->toBe($actionType);
        } catch (GameException $e) {
            // Some actions may fail validation on Sea Star board, that's expected
            $isValidationError = str_contains($e->getMessage(), 'cannot perform this action') ||
                                str_contains($e->getMessage(), 'No dive tokens available');
            expect($isValidationError)->toBeTrue();
        }
    }
});

test('get available actions works correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Test during preparation phase
    $actions = $actionHandler->getAvailableActionsForPlayer($player);
    expect($actions)->toHaveKey('phase_error');

    // Move to staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    // Test with no discs
    $actions = $actionHandler->getAvailableActionsForPlayer($player);
    expect($actions)->toHaveKey('disc_error');

    // Add discs and specialist
    $player->resources->addDiscsToStaging(3);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Test available actions
    $actions = $actionHandler->getAvailableActionsForPlayer($player->fresh());
    expect($actions['can_start_action'])->toBeTrue()
        ->and($actions['available_specialists']->count())->toBeGreaterThanOrEqual(1) // At least 1 (may include team leader)
        ->and($actions['staging_discs'])->toBe(3)
        ->and($actions['available_boards'])->toHaveKey('sea_star');

    // Test with action in progress
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $actions = $actionHandler->getAvailableActionsForPlayer($player->fresh());
    expect($actions['has_action_in_progress'])->toBeTrue()
        ->and($actions['current_step'])->toBe(1)
        ->and($actions['can_cancel'])->toBeTrue();
});

test('action state progression works correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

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

    // Step 1: Activation
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $state = $actionHandler->getCurrentActionState($player->fresh());
    expect($state['step'])->toBe(1)
        ->and($state['phase'])->toBe('specialist_activation');

    // Step 2: Execution
    $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star');
    $state = $actionHandler->getCurrentActionState($player->fresh());
    expect($state['step'])->toBe(3) // Skips to 3 since navigation is simple
        ->and($state['action_type'])->toBe('navigate')
        ->and($state)->toHaveKey('completed_at');

    // Step 3: Completion
    $actionHandler->completeCurrentAction($player);
    $state = $actionHandler->getCurrentActionState($player->fresh());
    expect($state)->toBeNull();
});

test('cancellation works at any step', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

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

    // Test cancellation after activation (step 1)
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    expect($specialist->fresh()->has_disc)->toBeTrue();

    $actionHandler->cancelCurrentAction($player);
    expect($specialist->fresh()->has_disc)->toBeFalse()
        ->and($player->fresh()->resources->discs_staging)->toBe(3);

    // Test cancellation after execution (step 3)
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star');

    $actionHandler->cancelCurrentAction($player);
    expect($specialist->fresh()->has_disc)->toBeFalse()
        ->and($player->fresh()->resources->discs_staging)->toBe(3)
        ->and($actionHandler->getCurrentActionState($player->fresh()))->toBeNull();
});

test('action framework handles placeholder actions correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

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

    $actionHandler->beginSpecialistAction($player, $specialist->id);

    // Test each placeholder action type
    $placeholderActions = [
        'dive' => 'Dive action executed',
        'research' => 'Research action executed (placeholder)',
        'sonar' => 'Sonar action executed (placeholder)',
        'conservation' => 'Conservation action executed (placeholder)',
    ];

    foreach ($placeholderActions as $actionType => $expectedMessage) {
        // Cancel and restart for each test
        $actionHandler->cancelCurrentAction($player);
        $actionHandler->beginSpecialistAction($player, $specialist->id);

        try {
            $result = $actionHandler->executeSpecialistAction($player, $actionType, 'sea_star');
            expect($result['result']['message'])->toBe($expectedMessage);
        } catch (GameException $e) {
            // Some actions may not be available on sea_star, that's expected
            $isValidationError = str_contains($e->getMessage(), 'cannot perform this action') ||
                                str_contains($e->getMessage(), 'No dive tokens available');
            expect($isValidationError)->toBeTrue();
        }
    }
});
