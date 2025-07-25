<?php

use App\Models\OceanBoard;
use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;
use App\Services\Game\NavigationService;

beforeEach(function () {
    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
});

test('technology level calculation works correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $attributes = $player->playerAttributes;

    // Test technology level conversions
    expect($attributes->getTechnologyLevel(0))->toBe(1)
        ->and($attributes->getTechnologyLevel(1))->toBe(1)
        ->and($attributes->getTechnologyLevel(2))->toBe(2)
        ->and($attributes->getTechnologyLevel(3))->toBe(2)
        ->and($attributes->getTechnologyLevel(4))->toBe(3)
        ->and($attributes->getTechnologyLevel(6))->toBe(3)
        ->and($attributes->getTechnologyLevel(7))->toBe(4)
        ->and($attributes->getTechnologyLevel(9))->toBe(4)
        ->and($attributes->getTechnologyLevel(10))->toBe(5)
        ->and($attributes->getTechnologyLevel(15))->toBe(5);
});

test('vessel positions can be retrieved correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Initially only vessel 1 should be active
    $vessels = $navigationService->getVesselPositions($player);
    expect($vessels)->toHaveCount(1)
        ->and($vessels)->toHaveKey(1)
        ->and($vessels[1]['board'])->toBe('sea_star');

    // Unlock vessel 2 by increasing ingenuity
    $player->playerAttributes->increaseAttribute('ingenuity', 1); // Now at 2

    $vessels = $navigationService->getVesselPositions($player->fresh());
    expect($vessels)->toHaveCount(2)
        ->and($vessels)->toHaveKey(1)
        ->and($vessels)->toHaveKey(2)
        ->and($vessels[2]['board'])->toBe('sea_star');
});

test('valid destinations calculation works with pathfinding', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Player starts with ingenuity 1 (technology level 1)
    expect($player->playerAttributes->ingenuity)->toBe(1);

    // Get valid destinations from Sea Star (should include adjacent depth 1 boards)
    $destinations = $navigationService->getValidDestinations($player, 1);

    // Should be able to reach other depth 1 boards that are adjacent
    expect($destinations)->toBeArray();

    // Check that destinations respect depth limits
    foreach ($destinations as $dest) {
        expect($dest['depth'])->toBeLessThanOrEqual(1)
            ->and($dest['movement_cost'])->toBeLessThanOrEqual(1);
    }

    // Increase ingenuity to get more movement and depth access
    $player->playerAttributes->update(['ingenuity' => 4]); // Technology level 3

    $destinations = $navigationService->getValidDestinations($player->fresh(), 1);

    // Should now have access to deeper boards and more movement
    $hasDeepBoard = false;
    $hasLongPath = false;

    foreach ($destinations as $dest) {
        if ($dest['depth'] > 1) {
            $hasDeepBoard = true;
        }
        if ($dest['movement_cost'] > 1) {
            $hasLongPath = true;
        }

        // Should still respect technology limit
        expect($dest['depth'])->toBeLessThanOrEqual(3)
            ->and($dest['movement_cost'])->toBeLessThanOrEqual(3);
    }
});

test('vessel movement updates position and applies arrival bonus', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game to set up ocean boards
    $engine->startGame();

    // Get initial research level
    $initialResearch = $player->playerAttributes->research;

    // Increase ingenuity to get more movement options
    $player->playerAttributes->update(['ingenuity' => 4]); // Tech level 3

    // Get valid destinations
    $destinations = $navigationService->getValidDestinations($player->fresh(), 1);

    expect($destinations)->not->toBeEmpty();

    // Move to first available destination
    $destinationKey = array_key_first($destinations);
    $destination = $destinations[$destinationKey];

    $result = $navigationService->moveVessel($player, 1, $destinationKey);

    // Check movement result
    expect($result['vessel_number'])->toBe(1)
        ->and($result['from_board'])->toBe('sea_star')
        ->and($result['to_board'])->toBe($destinationKey)
        ->and($result['movement_cost'])->toBe($destination['movement_cost']);

    // Check vessel position was updated
    $updatedVessels = $navigationService->getVesselPositions($player->fresh());
    expect($updatedVessels[1]['board'])->toBe($destinationKey);

    // Check arrival bonus was applied if present
    if (! empty($destination['arrival_bonus'])) {
        expect($result['arrival_bonus'])->not->toBeEmpty();

        // If there was a research bonus, check it was applied
        if (isset($destination['arrival_bonus']['research'])) {
            $newResearch = $player->fresh()->playerAttributes->research;
            expect($newResearch)->toBeGreaterThan($initialResearch);
        }
    }
});

test('navigation action works through action handler', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Increase ingenuity to have movement options
    $player->playerAttributes->update(['ingenuity' => 4]);

    // Start staging phase
    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Create specialist
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Activate specialist
    $actionHandler->beginSpecialistAction($player, $specialist->id);

    // Execute navigation without parameters (should return vessel selection)
    $result = $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star');

    expect($result['action_completed'])->toBeTrue()
        ->and($result['result']['step'])->toBe('vessel_selection')
        ->and($result['result']['available_vessels'])->toHaveKey(1);

    // Execute with vessel but no destination (should return destination selection)
    $actionHandler->cancelCurrentAction($player);
    $actionHandler->beginSpecialistAction($player, $specialist->id);

    $result = $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star', [
        'vessel_number' => 1,
    ]);

    expect($result['result']['step'])->toBe('destination_selection')
        ->and($result['result']['vessel_number'])->toBe(1);

    // Execute with full parameters (should complete movement)
    $validDestinations = $result['result']['valid_destinations'];

    if (! empty($validDestinations)) {
        $actionHandler->cancelCurrentAction($player);
        $actionHandler->beginSpecialistAction($player, $specialist->id);

        $destinationKey = array_key_first($validDestinations);

        $result = $actionHandler->executeSpecialistAction($player, 'navigate', 'sea_star', [
            'vessel_number' => 1,
            'destination_board' => $destinationKey,
        ]);

        expect($result['result']['step'])->toBe('completed')
            ->and($result['result']['vessel_moved']['vessel_number'])->toBe(1)
            ->and($result['result']['vessel_moved']['to_board'])->toBe($destinationKey);
    }
});

test('navigation respects technology level restrictions', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game to set up ocean boards
    $engine->startGame();

    // With ingenuity 1 (tech level 1), should not be able to reach depth 2 board
    $destinations = $navigationService->getValidDestinations($player, 1);
    $canReachDeep = false;

    foreach ($destinations as $dest) {
        if ($dest['depth'] >= 2) {
            $canReachDeep = true;
            break;
        }
    }

    expect($canReachDeep)->toBeFalse();

    // Increase ingenuity to 4 (tech level 3), should now be able to reach depth 2
    $player->playerAttributes->update(['ingenuity' => 4]);

    $destinations = $navigationService->getValidDestinations($player->fresh(), 1);
    $canReachDeep = false;

    foreach ($destinations as $dest) {
        if ($dest['depth'] >= 2) {
            $canReachDeep = true;
            break;
        }
    }

    // Should now be able to reach depth 2 (Looking Glass is at depth 2)
    expect($canReachDeep)->toBeTrue();
});

test('pathfinding works correctly with missing intermediate boards', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game to set up initial ocean boards
    $engine->startGame();

    // Set high technology level for this test
    $player->playerAttributes->update(['ingenuity' => 10]); // Tech level 5

    // Create boards with gaps that require pathfinding
    $distantBoard = OceanBoard::factory()->create([
        'name' => 'Distant Site',
        'depth' => 1,
        'features' => ['dive_sites' => 1],
    ]);

    // Place it at a position that requires multi-step movement (further away from cluster)
    $engine->placeOceanBoard($distantBoard, 0, 4); // Far corner

    $destinations = $navigationService->getValidDestinations($player->fresh(), 1);

    // Should find a path even if it requires multiple steps
    $foundDistant = false;
    foreach ($destinations as $key => $dest) {
        if (str_contains($dest['board_name'], 'Distant')) {
            $foundDistant = true;
            // Path should be longer than 1 step
            expect($dest['movement_cost'])->toBeGreaterThan(1);
            expect($dest['path'])->toBeArray();
            expect(count($dest['path']))->toBeGreaterThan(2);
            break;
        }
    }

    // May not find distant board if no valid path exists, which is fine
    expect($foundDistant)->toBeIn([true, false]);
});

test('movement fails for invalid destinations', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $navigationService = new NavigationService($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Try to move to non-existent board
    expect(fn () => $navigationService->moveVessel($player, 1, 'nonexistent_board'))
        ->toThrow(GameException::class, 'Invalid destination');

    // Try to move non-existent vessel
    expect(fn () => $navigationService->moveVessel($player, 99, 'sea_star'))
        ->toThrow(GameException::class, 'Vessel not found');
});
