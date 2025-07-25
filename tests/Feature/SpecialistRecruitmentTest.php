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

test('game creates specialist tray on initialization', function () {
    // First check we have specialists seeded
    $specialistCount = \App\Models\Specialist::count();
    expect($specialistCount)->toBeGreaterThan(0);

    // Check we have non-team-leader specialists
    $nonTeamLeaderCount = \App\Models\Specialist::where('is_team_leader', false)->count();
    expect($nonTeamLeaderCount)->toBeGreaterThan(0);

    $game = GameEngine::createGame('Test Game', 1, false);

    // Check database directly
    $trayCount = \App\Models\SpecialistTray::where('game_id', $game->id)->count();

    expect($trayCount)->toBeGreaterThan(0);

    // Check tray structure
    $tier1Count = \App\Models\SpecialistTray::where('game_id', $game->id)->where('tier', 1)->count();
    $tier5Count = \App\Models\SpecialistTray::where('game_id', $game->id)->where('tier', 5)->count();

    expect($tier1Count)->toBeGreaterThan(0)
        ->and($tier5Count)->toBe(1); // Only 1 tier 5 specialist in our seeder
});

test('player gets team leader when added to game', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Reload the relationship
    $gamePlayer->load('specialists.specialist');

    expect($gamePlayer->specialists)->toHaveCount(1);

    $teamLeader = $gamePlayer->specialists->first();
    expect($teamLeader->specialist->name)->toBe('Red Team Leader')
        ->and($teamLeader->is_senior)->toBeTrue()
        ->and($teamLeader->has_disc)->toBeFalse(); // Disc removed in phase 1
});

test('player reputation determines accessible tiers', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Test tier accessibility based on reputation
    expect($gamePlayer->playerAttributes->getMaxTierForReputation(0))->toBe(1)
        ->and($gamePlayer->playerAttributes->getMaxTierForReputation(2))->toBe(2)
        ->and($gamePlayer->playerAttributes->getMaxTierForReputation(4))->toBe(3)
        ->and($gamePlayer->playerAttributes->getMaxTierForReputation(7))->toBe(4)
        ->and($gamePlayer->playerAttributes->getMaxTierForReputation(10))->toBe(5);
});

test('player can recruit available specialist', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Find an available tier 1 specialist
    $availableTier1 = $game->specialistTray()
        ->where('tier', 1)
        ->where('is_available', true)
        ->first();

    expect($availableTier1)->not->toBeNull();

    // Player should be able to recruit tier 1 specialists
    $playerSpecialist = $actionHandler->recruitSpecialist($gamePlayer, $availableTier1->id);

    expect($playerSpecialist)->not->toBeNull()
        ->and($playerSpecialist->is_in_staging)->toBeTrue()
        ->and($playerSpecialist->has_disc)->toBeFalse()
        ->and($gamePlayer->fresh()->specialists)->toHaveCount(2); // Team leader + recruited

    // Tray slot should be marked as unavailable
    expect($availableTier1->fresh()->is_available)->toBeFalse()
        ->and($availableTier1->fresh()->recruited_by_player_id)->toBe($gamePlayer->id);
});

test('player cannot recruit specialist above their tier', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Player starts with 0 reputation (tier 1 only)
    expect($gamePlayer->playerAttributes->reputation)->toBe(0);

    // Try to recruit a tier 2 specialist
    $tier2Specialist = $game->specialistTray()
        ->where('tier', 2)
        ->where('is_available', true)
        ->first();

    expect(fn () => $actionHandler->recruitSpecialist($gamePlayer, $tier2Specialist->id))
        ->toThrow(GameException::class, 'Player does not meet requirements for this specialist');
});

test('player cannot recruit twice in same round', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Recruit first specialist
    $firstSpecialist = $game->specialistTray()
        ->where('tier', 1)
        ->where('is_available', true)
        ->first();

    $actionHandler->recruitSpecialist($gamePlayer, $firstSpecialist->id);

    // Try to recruit second specialist in same round
    $secondSpecialist = $game->specialistTray()
        ->where('tier', 1)
        ->where('is_available', true)
        ->first();

    expect(fn () => $actionHandler->recruitSpecialist($gamePlayer, $secondSpecialist->id))
        ->toThrow(GameException::class, 'Can only recruit one specialist per round');
});

test('recruitment applies immediate benefits', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);
    $actionHandler = new ActionHandler($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Get initial attribute values
    $initialReputation = $gamePlayer->playerAttributes->reputation;
    $initialResearch = $gamePlayer->playerAttributes->research;

    // Find a specialist with benefits (like Marine Biologist with research bonus)
    $specialistTray = $game->specialistTray()
        ->where('tier', 1)
        ->where('is_available', true)
        ->with('specialist')
        ->get();

    $biologistTray = $specialistTray->first(function ($tray) {
        return $tray->specialist->name === 'Marine Biologist';
    });

    if ($biologistTray) {
        $actionHandler->recruitSpecialist($gamePlayer, $biologistTray->id);

        // Should have gained research from Marine Biologist
        expect($gamePlayer->fresh()->playerAttributes->research)
            ->toBeGreaterThan($initialResearch);
    }
});

test('can get available specialists for player', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    // Player with 0 reputation should only see tier 1
    $available = $engine->getAvailableSpecialistsForPlayer($gamePlayer);

    expect($available)->toHaveKey(1)
        ->and($available)->not->toHaveKey(2);

    // Increase reputation and check again
    $gamePlayer->playerAttributes->update(['reputation' => 2]);

    $available = $engine->getAvailableSpecialistsForPlayer($gamePlayer->fresh());

    expect($available)->toHaveKey(1)
        ->and($available)->toHaveKey(2)
        ->and($available)->not->toHaveKey(3);
});
