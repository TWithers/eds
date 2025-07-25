<?php

use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    $this->user = User::factory()->create();

    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
});

test('player can add new discs based on inspiration level', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Test different inspiration levels
    $testCases = [
        ['inspiration' => 0, 'expected' => 2],
        ['inspiration' => 1, 'expected' => 2],
        ['inspiration' => 2, 'expected' => 3],
        ['inspiration' => 3, 'expected' => 3],
        ['inspiration' => 4, 'expected' => 4],
        ['inspiration' => 5, 'expected' => 4],
        ['inspiration' => 6, 'expected' => 5],
        ['inspiration' => 7, 'expected' => 5],
        ['inspiration' => 8, 'expected' => 6],
        ['inspiration' => 10, 'expected' => 6],
    ];

    foreach ($testCases as $case) {
        // Set inspiration level
        $gamePlayer->playerAttributes->update(['inspiration' => $case['inspiration']]);

        // Get initial staging count
        $initialStaging = $gamePlayer->resources->discs_staging;

        // Add new discs
        $discsAdded = $actionHandler->addNewDiscs($gamePlayer->fresh());

        expect($discsAdded)->toBe($case['expected'])
            ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging + $case['expected']);

        // Reset for next test
        $gamePlayer->resources->update(['discs_staging' => 0]);
        $gamePlayer->refresh();
    }
});

test('player can recover discs from activated specialists', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Set coordination level to 3 (can recover 2 discs)
    $gamePlayer->playerAttributes->update(['coordination' => 3]);

    // Create some activated specialists manually
    $specialist1 = $gamePlayer->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => true, // Activated
        'activation_data' => [],
    ]);

    $specialist2 = $gamePlayer->specialists()->create([
        'specialist_id' => 2,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => true, // Activated
        'activation_data' => [],
    ]);

    $specialist3 = $gamePlayer->specialists()->create([
        'specialist_id' => 3,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false, // Not activated
        'activation_data' => [],
    ]);

    // Set initial staging and board counts
    $gamePlayer->resources->update(['discs_staging' => 5, 'discs_board' => 2]);

    $initialStaging = $gamePlayer->resources->discs_staging;

    // Recover discs
    $discsRecovered = $actionHandler->recoverDiscsFromSpecialists($gamePlayer);

    // Should recover 2 discs (coordination allows 2, and we have 2 activated specialists)
    expect($discsRecovered)->toBe(2)
        ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging + 2);

    // Check that specialists were deactivated
    expect($specialist1->fresh()->has_disc)->toBeFalse()
        ->and($specialist2->fresh()->has_disc)->toBeFalse()
        ->and($specialist3->fresh()->has_disc)->toBeFalse(); // Was already false
});

test('disc recovery respects coordination limit', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Set coordination level to 1 (can only recover 1 disc)
    $gamePlayer->playerAttributes->update(['coordination' => 1]);

    // Create 3 activated specialists
    for ($i = 1; $i <= 3; $i++) {
        $gamePlayer->specialists()->create([
            'specialist_id' => $i,
            'is_senior' => false,
            'is_in_staging' => true,
            'has_disc' => true,
            'activation_data' => [],
        ]);
    }

    $initialStaging = $gamePlayer->resources->discs_staging;

    // Recover discs
    $discsRecovered = $actionHandler->recoverDiscsFromSpecialists($gamePlayer);

    // Should only recover 1 disc due to coordination limit
    expect($discsRecovered)->toBe(1)
        ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging + 1);

    // Check that only 1 specialist was deactivated (plus team leader who was already deactivated)
    $deactivatedCount = $gamePlayer->specialists()->where('has_disc', false)->count();
    expect($deactivatedCount)->toBe(2); // 1 newly deactivated + team leader
});

test('disc recovery handles no activated specialists', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Set high coordination level
    $gamePlayer->playerAttributes->update(['coordination' => 5]);

    // Create only non-activated specialists
    $gamePlayer->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false, // Not activated
        'activation_data' => [],
    ]);

    $initialStaging = $gamePlayer->resources->discs_staging;

    // Try to recover discs
    $discsRecovered = $actionHandler->recoverDiscsFromSpecialists($gamePlayer);

    // Should recover 0 discs
    expect($discsRecovered)->toBe(0)
        ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging);
});

test('disc recovery handles high coordination with few specialists', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Set coordination level to 5 (can recover 5 discs)
    $gamePlayer->playerAttributes->update(['coordination' => 8]);

    // Create only 2 activated specialists
    for ($i = 1; $i <= 2; $i++) {
        $gamePlayer->specialists()->create([
            'specialist_id' => $i,
            'is_senior' => false,
            'is_in_staging' => true,
            'has_disc' => true,
            'activation_data' => [],
        ]);
    }

    $initialStaging = $gamePlayer->resources->discs_staging;

    // Recover discs
    $discsRecovered = $actionHandler->recoverDiscsFromSpecialists($gamePlayer);

    // Should only recover 2 discs (limited by number of activated specialists)
    expect($discsRecovered)->toBe(2)
        ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging + 2);
});

test('complete preparation phase performs both actions', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Start preparation phase to make player current
    $engine->startPreparationPhase();

    // Set attributes
    $gamePlayer->playerAttributes->update([
        'inspiration' => 4, // Should add 4 discs
        'coordination' => 3, // Should recover 2 discs
    ]);

    // Create 3 activated specialists
    for ($i = 1; $i <= 3; $i++) {
        $gamePlayer->specialists()->create([
            'specialist_id' => $i,
            'is_senior' => false,
            'is_in_staging' => true,
            'has_disc' => true,
            'activation_data' => [],
        ]);
    }

    $initialStaging = $gamePlayer->resources->discs_staging;

    // Complete preparation phase
    $results = $actionHandler->completePreparationPhase($gamePlayer);

    expect($results['new_discs'])->toBe(4)
        ->and($results['recovered_discs'])->toBe(2)
        ->and($results['phase_transitioned'])->toBeTrue() // Single player, should transition
        ->and($results['new_phase'])->toBe('staging')
        ->and($gamePlayer->fresh()->resources->discs_staging)->toBe($initialStaging + 4 + 2);
});

test('attribute conversion methods work correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');
    $attributes = $gamePlayer->playerAttributes;

    // Test inspiration to disc count conversion
    expect($attributes->getDiscCountForInspiration(0))->toBe(2)
        ->and($attributes->getDiscCountForInspiration(1))->toBe(2)
        ->and($attributes->getDiscCountForInspiration(2))->toBe(3)
        ->and($attributes->getDiscCountForInspiration(4))->toBe(4)
        ->and($attributes->getDiscCountForInspiration(6))->toBe(5)
        ->and($attributes->getDiscCountForInspiration(8))->toBe(6);

    // Test coordination to recovery count conversion
    expect($attributes->getMaxDiscRecoveryForCoordination(0))->toBe(1)
        ->and($attributes->getMaxDiscRecoveryForCoordination(1))->toBe(1)
        ->and($attributes->getMaxDiscRecoveryForCoordination(2))->toBe(2)
        ->and($attributes->getMaxDiscRecoveryForCoordination(4))->toBe(3)
        ->and($attributes->getMaxDiscRecoveryForCoordination(6))->toBe(4)
        ->and($attributes->getMaxDiscRecoveryForCoordination(8))->toBe(5);
});

test('phase 1 actions only work during preparation phase', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Change to staging phase
    $game->update(['current_phase' => 'staging']);

    // Try to add new discs in wrong phase
    expect(fn () => $actionHandler->addNewDiscs($gamePlayer))
        ->toThrow(GameException::class, 'Can only add new discs during preparation phase');

    // Try to recover discs in wrong phase
    expect(fn () => $actionHandler->recoverDiscsFromSpecialists($gamePlayer))
        ->toThrow(GameException::class, 'Can only recover discs during preparation phase');

    // Try to complete preparation in wrong phase
    expect(fn () => $actionHandler->completePreparationPhase($gamePlayer))
        ->toThrow(GameException::class, 'Can only complete preparation during preparation phase');
});
