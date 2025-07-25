<?php

namespace App\Missions;

use App\Models\Game;

/**
 * Example usage of Mission1 class
 * This shows how to integrate Mission 1 into your game flow
 */
class Mission1Usage
{
    /**
     * Example: Setting up a new game with Mission 1
     */
    public static function setupNewGame(int $playerCount): array
    {
        $mission1 = new Mission1;
        $mission = $mission1->getMission();

        // Validate player count
        if (! $mission->supportsPlayerCount($playerCount)) {
            return ['error' => 'Mission 1 does not support '.$playerCount.' players'];
        }

        // Get setup requirements
        $setup = [
            'mission_name' => $mission->name,
            'description' => $mission->description,
            'ocean_boards' => $mission->setup->oceanBoards->map(function ($board) {
                return [
                    'id' => $board->id,
                    'name' => $board->name,
                    'position' => $board->position->toString(),
                    'is_random' => $board->isRandom,
                    'is_launch_zone' => $board->isLaunchZone(),
                ];
            })->toArray(),
            'special_rules' => $mission->setup->specialRules,
            'cooperative_thresholds' => $mission1->getCooperativeThresholds($playerCount),
            'impact_board' => [
                'rotation' => $mission->impactBoard->rotation,
                'starter_hexes' => $mission->impactBoard->getStarterHexes()->count(),
                'total_hexes' => $mission->impactBoard->hexes->count(),
                'total_points' => $mission->impactBoard->calculateTotalPoints(),
            ],
        ];

        return $setup;
    }

    /**
     * Example: Validate a hex placement during gameplay
     */
    public static function validateHexPlacement(string $hexCoordinates, Game $game): array
    {
        $mission1 = new Mission1;

        $canPlace = $mission1->canPlaceMarkerOnHex($hexCoordinates, $game);
        $hex = $mission1->getMission()->impactBoard->getHexByCoordinates($hexCoordinates);

        if (! $hex) {
            return [
                'valid' => false,
                'reason' => 'Hex coordinates not found',
            ];
        }

        return [
            'valid' => $canPlace,
            'hex_info' => [
                'type' => $hex->type->value,
                'points' => $hex->points,
                'rewards' => $hex->rewards,
                'is_starter' => $hex->isStarter,
            ],
            'reason' => $canPlace ? 'Placement allowed' : 'Placement not allowed',
        ];
    }

    /**
     * Example: Calculate end game scoring
     */
    public static function calculateFinalScore(Game $game): array
    {
        $mission1 = new Mission1;
        $scores = $mission1->calculateTotalScore($game);
        $playerCount = $game->players()->count();
        $thresholds = $mission1->getCooperativeThresholds($playerCount);

        return [
            'individual_scores' => $scores,
            'cooperative_success' => [
                'impact_board' => $scores['impact_board'] >= $thresholds['impact_board'],
                'discover' => $scores['discover'] >= $thresholds['discover'],
                'journal' => $scores['journal'] >= $thresholds['journal'],
                'conserve' => $scores['conserve'] >= $thresholds['conserve'],
            ],
            'thresholds' => $thresholds,
            'total_score' => $scores['total'],
        ];
    }

    /**
     * Example: Get mission analysis for UI display
     */
    public static function getMissionAnalysis(): array
    {
        $mission1 = new Mission1;

        return [
            'basic_info' => [
                'name' => $mission1->getMission()->name,
                'description' => $mission1->getMission()->description,
                'difficulty' => 'Beginner',
                'estimated_time' => '45-60 minutes',
            ],
            'rewards_breakdown' => $mission1->getRewardsAnalysis(),
            'goals' => $mission1->getMission()->goals->map(function ($goal) {
                return [
                    'title' => $goal->title,
                    'description' => $goal->description,
                    'competitive_points' => $goal->getCompetitivePoints(),
                    'solo_points' => $goal->getSoloPoints(),
                    'type' => $goal->type->value,
                ];
            })->toArray(),
            'strategy_tips' => [
                'Focus on spreading across the impact board for maximum points',
                'Prioritize research rewards early for better action economy',
                'Use entry hexes strategically to access different board areas',
                'Remember: Mission 1 rewards any ocean activity!',
            ],
        ];
    }
}
