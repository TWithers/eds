<?php

use App\Models\DiveToken;
use App\Models\Game;
use App\Models\OceanBoard;
use App\Models\User;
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
            'research_value' => rand(1, 4),
            'additional_value' => [],
        ]);
    }
});

test('ocean board placement adds dive tokens when board has dive sites', function () {
    // Create game without mission setup
    $game = Game::create([
        'name' => 'Test Game',
        'scenario' => 1,
        'current_players' => 0,
        'status' => 'setup',
        'current_round' => 1,
        'current_phase' => 'preparation',
        'game_data' => [],
    ]);
    $engine = new GameEngine($game);

    // Create an ocean board with dive sites
    $oceanBoard = OceanBoard::factory()->create([
        'features' => [
            'dive_sites' => 3,
            'sonar_tracks' => 1,
            'discovery_bonus' => ['research' => 1],
        ],
    ]);

    // Place the board
    $gameBoard = $engine->placeOceanBoard($oceanBoard, 1, 1);

    // Should have created 3 dive tokens
    expect($game->fresh()->diveTokens)->toHaveCount(3)
        ->and($gameBoard->diveTokens)->toHaveCount(3);

    // All tokens should be unused and placed on correct dive sites
    $tokens = $gameBoard->diveTokens;
    expect($tokens->every(fn ($token) => ! $token->is_used))->toBeTrue()
        ->and($tokens->pluck('dive_site_index')->sort()->values()->toArray())->toBe([0, 1, 2])
        ->and($tokens->every(fn ($token) => $token->ocean_board_id === $gameBoard->id))->toBeTrue();
});

test('ocean board placement without dive sites does not add tokens', function () {
    // Create game without mission setup
    $game = Game::create([
        'name' => 'Test Game',
        'scenario' => 1,
        'current_players' => 0,
        'status' => 'setup',
        'current_round' => 1,
        'current_phase' => 'preparation',
        'game_data' => [],
    ]);
    $engine = new GameEngine($game);

    // Create an ocean board without dive sites
    $oceanBoard = OceanBoard::factory()->create([
        'features' => [
            'dive_sites' => 0,
            'sonar_tracks' => 2,
        ],
    ]);

    // Place the board
    $gameBoard = $engine->placeOceanBoard($oceanBoard, 1, 1);

    // Should have no dive tokens
    expect($game->fresh()->diveTokens)->toHaveCount(0)
        ->and($gameBoard->diveTokens)->toHaveCount(0);
});

test('ocean board placement applies discovery bonuses to discoverer', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Get initial attributes
    $initialResearch = $player->playerAttributes->research;
    $initialReputation = $player->playerAttributes->reputation;

    // Create an ocean board with discovery bonuses
    $oceanBoard = OceanBoard::factory()->create([
        'features' => [
            'dive_sites' => 2,
            'discovery_bonus' => [
                'research' => 2,
                'reputation' => 1,
            ],
        ],
    ]);

    // Place the board with discoverer
    $gameBoard = $engine->placeOceanBoard($oceanBoard, 1, 1, $player);

    // Check bonuses were applied
    $player->refresh();
    expect($player->playerAttributes->research)->toBe($initialResearch + 2)
        ->and($player->playerAttributes->reputation)->toBe($initialReputation + 1);
});

test('ocean board placement during setup does not apply discovery bonuses', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    // Get initial attributes
    $initialResearch = $player->playerAttributes->research;
    $initialReputation = $player->playerAttributes->reputation;

    // Create an ocean board with discovery bonuses
    $oceanBoard = OceanBoard::factory()->create([
        'features' => [
            'dive_sites' => 2,
            'discovery_bonus' => [
                'research' => 2,
                'reputation' => 1,
            ],
        ],
    ]);

    // Place the board without discoverer (setup phase)
    $gameBoard = $engine->placeOceanBoard($oceanBoard, 1, 1);

    // Check no bonuses were applied
    $player->refresh();
    expect($player->playerAttributes->research)->toBe($initialResearch)
        ->and($player->playerAttributes->reputation)->toBe($initialReputation);
});

test('dive tokens are drawn from shuffled supply', function () {
    // Create game without mission setup
    $game = Game::create([
        'name' => 'Test Game',
        'scenario' => 1,
        'current_players' => 0,
        'status' => 'setup',
        'current_round' => 1,
        'current_phase' => 'preparation',
        'game_data' => [],
    ]);
    $engine = new GameEngine($game);

    // Create two ocean boards with dive sites
    $board1 = OceanBoard::factory()->create(['features' => ['dive_sites' => 2]]);
    $board2 = OceanBoard::factory()->create(['features' => ['dive_sites' => 3]]);

    // Place the boards
    $gameBoard1 = $engine->placeOceanBoard($board1, 1, 1);
    $gameBoard2 = $engine->placeOceanBoard($board2, 2, 1);

    // Should have 5 total tokens
    expect($game->fresh()->diveTokens)->toHaveCount(5);

    // Tokens should be different (from shuffled supply)
    $allTokens = $game->fresh()->diveTokens;
    $tokenIds = $allTokens->pluck('dive_token_id')->toArray();

    // Should have valid dive token IDs (allow duplicates since the same DiveToken can appear multiple times)
    $uniqueTokenIds = array_unique($tokenIds);
    expect(DiveToken::whereIn('id', $uniqueTokenIds)->count())->toBe(count($uniqueTokenIds));
});

test('game maintains dive token shuffle order', function () {
    // Create game without mission setup
    $game = Game::create([
        'name' => 'Test Game',
        'scenario' => 1,
        'current_players' => 0,
        'status' => 'setup',
        'current_round' => 1,
        'current_phase' => 'preparation',
        'game_data' => [],
    ]);
    $engine = new GameEngine($game);

    // Place first board
    $board1 = OceanBoard::factory()->create(['features' => ['dive_sites' => 2]]);
    $engine->placeOceanBoard($board1, 1, 1);

    // Get game data to check shuffle order was created
    $gameData = $game->fresh()->game_data;
    expect($gameData)->toHaveKey('dive_token_order')
        ->and($gameData)->toHaveKey('next_dive_token_index')
        ->and($gameData['next_dive_token_index'])->toBe(2);

    // Place second board
    $board2 = OceanBoard::factory()->create(['features' => ['dive_sites' => 1]]);
    $engine->placeOceanBoard($board2, 2, 1);

    // Index should advance
    $gameData = $game->fresh()->game_data;
    expect($gameData['next_dive_token_index'])->toBe(3);
});

test('mission 1 setup places boards correctly with dive tokens', function () {
    $game = GameEngine::createGame('Test Game');

    // Game should have 4 ocean boards from Mission 1 setup
    $gameBoards = $game->fresh()->oceanBoards;
    expect($gameBoards)->toHaveCount(4);

    // Sea Star should have dive tokens (4 dive sites)
    $seaStar = $gameBoards->filter(fn ($board) => $board->oceanBoard->name === 'The Sea Star')->first();
    expect($seaStar)->not->toBeNull()
        ->and($seaStar->diveTokens)->toHaveCount(4);

    // Volcanic Island should have dive tokens (2 dive sites)
    $volcanicIsland = $gameBoards->filter(fn ($board) => $board->oceanBoard->name === 'Volcanic Island')->first();
    expect($volcanicIsland)->not->toBeNull()
        ->and($volcanicIsland->diveTokens)->toHaveCount(2);

    // Looking Glass should have dive tokens (1 dive site)
    $lookingGlass = $gameBoards->filter(fn ($board) => $board->oceanBoard->name === 'The Looking Glass')->first();
    expect($lookingGlass)->not->toBeNull()
        ->and($lookingGlass->diveTokens)->toHaveCount(1);

    // Total should be 7 dive tokens (4 + 2 + 1 + random board's dive sites)
    expect($game->fresh()->diveTokens->count())->toBeGreaterThanOrEqual(7);
});

test('ocean board placement logs events correctly', function () {
    // Create game without mission setup to avoid interference
    $game = Game::create([
        'name' => 'Test Game',
        'scenario' => 1,
        'current_players' => 0,
        'status' => 'setup',
        'current_round' => 1,
        'current_phase' => 'preparation',
        'game_data' => [],
    ]);
    $engine = new GameEngine($game);

    $user = User::factory()->create();
    $player = $engine->addPlayer($user, 'red');

    $oceanBoard = OceanBoard::factory()->create([
        'name' => 'Test Board',
        'features' => [
            'dive_sites' => 2,
            'discovery_bonus' => ['research' => 1],
        ],
    ]);

    // Place the board with discoverer
    $engine->placeOceanBoard($oceanBoard, 3, 2, $player);

    // Check events were logged
    $events = $game->fresh()->events;
    $placementEvent = $events->where('event_type', 'ocean_board_placed')->first();
    $bonusEvent = $events->where('event_type', 'discovery_bonus_applied')->first();

    expect($placementEvent)->not->toBeNull()
        ->and($placementEvent->event_data['ocean_board_name'])->toBe('Test Board')
        ->and($placementEvent->event_data['position_x'])->toBe(3)
        ->and($placementEvent->event_data['position_y'])->toBe(2)
        ->and($placementEvent->event_data['dive_sites'])->toBe(2)
        ->and($placementEvent->event_data['discoverer_id'])->toBe($player->id);

    expect($bonusEvent)->not->toBeNull()
        ->and($bonusEvent->event_data['player_id'])->toBe($player->id)
        ->and($bonusEvent->event_data['bonuses'])->toBe(['research' => 1]);
});
