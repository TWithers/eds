<?php

use App\Models\DiveToken;
use App\Models\User;
use App\Services\Game\ActionHandler;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    // Seed specialists for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);

    // Create dive tokens for testing (simulating the 36 token supply)
    for ($i = 1; $i <= 12; $i++) {
        DiveToken::create([
            'image_path' => "/images/dive_token_{$i}.jpg",
            'features' => [],
            'count' => 3, // Each token type appears 3 times
            'research_value' => rand(2, 4),
            'additional_value' => [],
        ]);
    }
});

test('player can dive and take dive token', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Start game to set up ocean boards
    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Create specialist with dive ability
    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Activate specialist and perform dive action
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star');

    // Should present choice to use immediately or store
    expect($result['action_completed'])->toBeTrue()
        ->and($result['result']['action'])->toBe('dive')
        ->and($result['result']['step'])->toBe('use_or_store')
        ->and($result['result']['dive_token'])->toHaveKey('research_value')
        ->and($result['result']['message'])->toContain('Use dive token immediately or store');
});

test('player can choose to use dive token immediately', function () {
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

    $initialResearch = $player->playerAttributes->research;

    // Perform dive and choose to use immediately
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star', [
        'token_choice' => 'use_immediately',
    ]);

    expect($result['result']['step'])->toBe('completed')
        ->and($result['result']['token_used'])->toBeTrue()
        ->and($result['result']['research_gained'])->toBeGreaterThan(0);

    // Check research was actually applied
    $newResearch = $player->fresh()->playerAttributes->research;
    expect($newResearch)->toBeGreaterThan($initialResearch);

    // Check player has no stored token
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeFalse();
});

test('player can choose to store dive token', function () {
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

    $initialResearch = $player->playerAttributes->research;

    // Perform dive and choose to store
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star', [
        'token_choice' => 'store_new',
    ]);

    expect($result['result']['step'])->toBe('completed')
        ->and($result['result']['token_stored'])->toBeTrue()
        ->and($result['result']['message'])->toContain('stored for later use');

    // Check research was NOT applied yet
    $newResearch = $player->fresh()->playerAttributes->research;
    expect($newResearch)->toBe($initialResearch);

    // Check player has stored token
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeTrue();
});

test('player with stored token must choose between tokens', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Give player a stored dive token by taking one from the board first
    $gameBoard = $game->oceanBoards()->whereHas('oceanBoard', function ($query) {
        $query->where('name', 'The Sea Star');
    })->first();

    $availableToken = $gameBoard->diveTokens()->where('is_used', false)->first();
    $availableToken->use($player->fresh(), 'stored');
    $player->resources->storeDiveToken($availableToken);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Perform dive - should present choice between tokens
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star');

    expect($result['result']['step'])->toBe('token_choice')
        ->and($result['result']['new_token'])->toHaveKey('research_value')
        ->and($result['result']['stored_token'])->toHaveKey('research_value')
        ->and($result['result']['message'])->toContain('Choose which dive token to use');
});

test('player can choose to use new token over stored token', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Give player a stored dive token by taking one from the board first
    $gameBoard = $game->oceanBoards()->whereHas('oceanBoard', function ($query) {
        $query->where('name', 'The Sea Star');
    })->first();

    $availableToken = $gameBoard->diveTokens()->where('is_used', false)->first();
    $availableToken->use($player->fresh(), 'stored');
    $player->resources->storeDiveToken($availableToken);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    $initialResearch = $player->playerAttributes->research;

    // Choose to use new token
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star', [
        'token_choice' => 'use_new',
    ]);

    expect($result['result']['step'])->toBe('completed')
        ->and($result['result']['token_used'])->toBeTrue();

    // Check research was applied
    $newResearch = $player->fresh()->playerAttributes->research;
    expect($newResearch)->toBeGreaterThan($initialResearch);

    // Check stored token was cleared
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeFalse();
});

test('player can choose to use stored token over new token', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Give player a stored dive token by taking one from the board first
    $gameBoard = $game->oceanBoards()->whereHas('oceanBoard', function ($query) {
        $query->where('name', 'The Sea Star');
    })->first();

    $availableToken = $gameBoard->diveTokens()->where('is_used', false)->first();
    $storedResearchValue = $availableToken->getResearchValue();
    $availableToken->use($player->fresh(), 'stored');
    $player->resources->storeDiveToken($availableToken);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    $initialResearch = $player->playerAttributes->research;

    // Choose to use stored token
    $actionHandler->beginSpecialistAction($player, $specialist->id);
    $result = $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star', [
        'token_choice' => 'use_stored',
    ]);

    expect($result['result']['step'])->toBe('completed')
        ->and($result['result']['token_used'])->toBeTrue()
        ->and($result['result']['research_gained'])->toBe($storedResearchValue);

    // Check research was applied
    $newResearch = $player->fresh()->playerAttributes->research;
    expect($newResearch)->toBe($initialResearch + $storedResearchValue);

    // Check stored token was cleared
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeFalse();
});

test('dive fails when no dive tokens available', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();
    $engine->startStagingPhase();

    $player->resources->addDiscsToStaging(3);

    // Remove all dive tokens from sea star
    $gameBoard = $game->oceanBoards()->whereHas('oceanBoard', function ($query) {
        $query->where('name', 'The Sea Star');
    })->first();

    $gameBoard->diveTokens()->update(['is_used' => true]);

    $specialist = $player->specialists()->create([
        'specialist_id' => 1,
        'is_senior' => false,
        'is_in_staging' => true,
        'has_disc' => false,
        'activation_data' => [],
    ]);

    // Try to dive - should fail
    $actionHandler->beginSpecialistAction($player, $specialist->id);

    expect(fn () => $actionHandler->executeSpecialistAction($player, 'dive', 'sea_star'))
        ->toThrow(GameException::class, 'No dive tokens available');
});

test('dive validation works correctly', function () {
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

    // Check validation - Sea Star should allow diving (has dive sites)
    $canDive = $actionHandler->validateSpecialistAction($player, $specialist, 'dive', 'sea_star');
    expect($canDive)->toBeTrue();

    // TODO: Test board without dive sites when we have such boards in the game
});

test('dive token storage and retrieval methods work', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $engine->startGame();

    // Initially no stored token
    expect($player->resources->hasStoredDiveToken())->toBeFalse()
        ->and($player->resources->getStoredDiveToken())->toBeNull();

    // Get a dive token from the board
    $gameBoard = $game->oceanBoards()->whereHas('oceanBoard', function ($query) {
        $query->where('name', 'The Sea Star');
    })->first();

    $diveToken = $gameBoard->diveTokens()->where('is_used', false)->first();

    $player->resources->storeDiveToken($diveToken);

    // Check token is stored
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeTrue()
        ->and($player->fresh()->resources->getStoredDiveToken()->id)->toBe($diveToken->id);

    // Clear stored token
    $player->resources->clearStoredDiveToken();

    // Check token is cleared
    expect($player->fresh()->resources->hasStoredDiveToken())->toBeFalse()
        ->and($player->fresh()->resources->getStoredDiveToken())->toBeNull();
});
