<?php

use App\Missions\GoalType;
use App\Missions\HexType;
use App\Missions\MissionDemo;
use App\Missions\MissionLoader;

describe('Mission Class Structure', function () {
    beforeEach(function () {
        // Clear mission cache before each test
        MissionLoader::clearCache();
    });

    it('can load Mission 1 from JSON data', function () {
        $mission = MissionLoader::getMissionById(1);

        expect($mission)->not->toBeNull();
        expect($mission->id)->toBe(1);
        expect($mission->name)->toBe('The Call of the Ocean');
        expect($mission->playerCount)->toContain(1, 2, 3, 4, 5);
    });

    it('correctly parses mission setup data', function () {
        $mission = MissionLoader::getMissionById(1);

        expect($mission->setup->maxDepth)->toBe(5);
        expect($mission->setup->maxColumns)->toBe(5);
        expect($mission->setup->oceanBoards)->toHaveCount(4);

        $launchBoard = $mission->setup->oceanBoards->first(fn ($board) => $board->isLaunchZone());
        expect($launchBoard)->not->toBeNull();
        expect($launchBoard->name)->toBe('The Sea Star');
    });

    it('correctly parses impact board hexes', function () {
        $mission = MissionLoader::getMissionById(1);

        expect($mission->impactBoard->hexes)->not->toBeEmpty();
        expect($mission->impactBoard->rotation)->toBe(30);

        $starterHexes = $mission->impactBoard->getStarterHexes();
        expect($starterHexes)->not->toBeEmpty();

        // Check that hex types are correctly parsed
        $entryHexes = $mission->impactBoard->getHexesByType(HexType::ENTRY);
        expect($entryHexes)->not->toBeEmpty();
    });

    it('correctly parses mission goals', function () {
        $mission = MissionLoader::getMissionById(1);

        expect($mission->goals)->toHaveCount(3);

        $discoverGoal = $mission->goals->first(fn ($goal) => $goal->type === GoalType::SONAR_PLACEMENT);
        expect($discoverGoal)->not->toBeNull();
        expect($discoverGoal->title)->toBe('Discover');
        expect($discoverGoal->getCompetitivePoints())->toBe(5);
        expect($discoverGoal->getSoloPoints())->toBe(3);
    });

    it('can find adjacent hexes correctly', function () {
        $mission = MissionLoader::getMissionById(1);
        $starterHex = $mission->impactBoard->getStarterHexes()->first();

        $adjacentHexes = $mission->impactBoard->getAdjacentHexes($starterHex);
        expect($adjacentHexes)->not->toBeEmpty();
    });

    it('validates missions correctly', function () {
        $mission = MissionLoader::getMissionById(1);
        $errors = MissionLoader::validateMission($mission);

        expect($errors)->toBeEmpty();
    });

    it('can filter missions by player count', function () {
        $soloMissions = MissionLoader::getMissionsForPlayerCount(1);
        expect($soloMissions)->not->toBeEmpty();

        foreach ($soloMissions as $mission) {
            expect($mission->supportsPlayerCount(1))->toBeTrue();
        }
    });

    it('calculates impact board total points', function () {
        $mission = MissionLoader::getMissionById(1);
        $totalPoints = $mission->impactBoard->calculateTotalPoints();

        expect($totalPoints)->toBeGreaterThan(0);
    });

    it('can find hexes by reward type', function () {
        $mission = MissionLoader::getMissionById(1);

        $reputationHexes = $mission->impactBoard->getHexesByReward('reputation');
        expect($reputationHexes)->not->toBeEmpty();

        $researchHexes = $mission->impactBoard->getHexesByReward('research');
        expect($researchHexes)->not->toBeEmpty();
    });

    it('provides cooperative thresholds for different player counts', function () {
        $mission = MissionLoader::getMissionById(1);

        $impactBoardThreshold = $mission->cooperativeGoals->getThresholdForPlayerCount(3);
        expect($impactBoardThreshold)->toBe(45);

        $discoverGoal = $mission->goals->first(fn ($goal) => $goal->type === GoalType::SONAR_PLACEMENT);
        $goalThreshold = $discoverGoal->getThresholdForPlayerCount(3);
        expect($goalThreshold)->toBe(15);
    });
});

describe('Mission Demo Functions', function () {
    it('can analyze Mission 1 structure', function () {
        $analysis = MissionDemo::demonstrateMission1();

        expect($analysis)->toHaveKey('basic_info');
        expect($analysis)->toHaveKey('setup_analysis');
        expect($analysis)->toHaveKey('impact_board_analysis');
        expect($analysis)->toHaveKey('rewards_analysis');
        expect($analysis)->toHaveKey('goals_analysis');

        expect($analysis['basic_info']['name'])->toBe('The Call of the Ocean');
        expect($analysis['impact_board_analysis']['total_hexes'])->toBeGreaterThan(0);
    });

    it('can demonstrate hex connectivity', function () {
        $connectivity = MissionDemo::demonstrateHexConnectivity();

        expect($connectivity)->toHaveKey('starter_hex');
        expect($connectivity)->toHaveKey('adjacent_hexes');
        expect($connectivity['total_adjacent'])->toBeGreaterThanOrEqual(0);
    });

    it('can validate all missions', function () {
        $validation = MissionDemo::validateAllMissions();

        expect($validation)->not->toBeEmpty();
        expect($validation[1]['name'])->toBe('The Call of the Ocean');
        expect($validation[1]['valid'])->toBeTrue();
    });
});
