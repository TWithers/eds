<?php

namespace App\Missions;

/**
 * Demonstration script showing how to use the Mission class structure
 * This would typically be called from a controller or service
 */
class MissionDemo
{
    public static function demonstrateMission1(): array
    {
        // Load Mission 1
        $mission = MissionLoader::getMissionById(1);

        if (! $mission) {
            return ['error' => 'Mission 1 not found'];
        }

        $analysis = [
            'basic_info' => [
                'id' => $mission->id,
                'name' => $mission->name,
                'description' => $mission->description,
                'supported_players' => $mission->playerCount,
                'max_depth' => $mission->getMaxDepth(),
                'max_columns' => $mission->getMaxColumns(),
            ],
            'setup_analysis' => [
                'total_ocean_boards' => $mission->setup->oceanBoards->count(),
                'random_boards' => $mission->setup->getRandomBoards()->count(),
                'fixed_boards' => $mission->setup->getFixedBoards()->count(),
                'launch_zones' => $mission->setup->oceanBoards
                    ->filter(fn ($board) => $board->isLaunchZone())
                    ->pluck('name')->toArray(),
                'special_rules_count' => count($mission->setup->specialRules),
            ],
            'impact_board_analysis' => [
                'total_hexes' => $mission->impactBoard->hexes->count(),
                'starter_hexes' => $mission->impactBoard->getStarterHexes()->count(),
                'entry_hexes' => $mission->impactBoard->getHexesByType(HexType::ENTRY)->count(),
                'standard_hexes' => $mission->impactBoard->getHexesByType(HexType::STANDARD)->count(),
                'special_hexes' => $mission->impactBoard->getHexesByType(HexType::SPECIAL)->count(),
                'total_points_available' => $mission->impactBoard->calculateTotalPoints(),
                'rotation' => $mission->impactBoard->rotation,
            ],
            'rewards_analysis' => [
                'reputation_hexes' => $mission->impactBoard->getHexesByReward('reputation')->count(),
                'research_hexes' => $mission->impactBoard->getHexesByReward('research')->count(),
                'inspiration_hexes' => $mission->impactBoard->getHexesByReward('inspiration')->count(),
                'coordination_hexes' => $mission->impactBoard->getHexesByReward('coordination')->count(),
                'ingenuity_hexes' => $mission->impactBoard->getHexesByReward('ingenuity')->count(),
                'disc_hexes' => $mission->impactBoard->getHexesByReward('disc')->count(),
            ],
            'goals_analysis' => [
                'total_goals' => $mission->goals->count(),
                'goal_types' => $mission->goals->map(fn ($goal) => $goal->type->value)->toArray(),
                'competitive_points' => $mission->goals->map(fn ($goal) => [
                    'title' => $goal->title,
                    'competitive' => $goal->getCompetitivePoints(),
                    'solo' => $goal->getSoloPoints(),
                ])->toArray(),
            ],
            'cooperative_thresholds' => [
                'impact_board' => $mission->cooperativeGoals->getAllThresholds(),
                'goals' => $mission->goals->map(fn ($goal) => [
                    'title' => $goal->title,
                    'thresholds' => $goal->cooperativeThresholds,
                ])->toArray(),
            ],
        ];

        return $analysis;
    }

    public static function demonstrateHexConnectivity(): array
    {
        $mission = MissionLoader::getMissionById(1);

        if (! $mission) {
            return ['error' => 'Mission 1 not found'];
        }

        // Get a starter hex and find its adjacent hexes
        $starterHex = $mission->impactBoard->getStarterHexes()->first();
        $adjacentHexes = $mission->impactBoard->getAdjacentHexes($starterHex);

        return [
            'starter_hex' => [
                'coordinates' => $starterHex->coordinates,
                'type' => $starterHex->type->value,
                'rewards' => $starterHex->rewards,
                'points' => $starterHex->points,
            ],
            'adjacent_hexes' => $adjacentHexes->map(fn ($hex) => [
                'coordinates' => $hex->coordinates,
                'type' => $hex->type->value,
                'rewards' => $hex->rewards,
                'points' => $hex->points,
            ])->toArray(),
            'total_adjacent' => $adjacentHexes->count(),
        ];
    }

    public static function validateAllMissions(): array
    {
        $missions = MissionLoader::loadMissions();
        $validationResults = [];

        foreach ($missions as $mission) {
            $errors = MissionLoader::validateMission($mission);
            $validationResults[$mission->id] = [
                'name' => $mission->name,
                'valid' => empty($errors),
                'errors' => $errors,
            ];
        }

        return $validationResults;
    }
}
