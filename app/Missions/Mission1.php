<?php

namespace App\Missions;

use App\Models\Game;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Traits\ForwardsCalls;

/**
 * Mission 1: "The Call of the Ocean"
 *
 * A concrete implementation of Mission 1 with specific game logic,
 * scoring rules, and validation methods for this introductory mission.
 */
#[Singleton]
class Mission1
{
    use ForwardsCalls;

    private Mission $mission;

    public function __call(string $method, array $parameters = [])
    {
        return $this->forwardCallTo($this->mission, $method, $parameters);
    }

    public function __construct()
    {
        $this->mission = $this->createMission();
    }

    /**
     * Create the Mission 1 instance with all data from JSON
     */
    private function createMission(): Mission
    {
        return Mission::fromArray([
            'id' => 1,
            'name' => 'The Call of the Ocean',
            'description' => "Since it's your first day in charge of a team, we'll keep the mission simple and let you get your sea legs. Pretty much anything you do in the ocean will have value today!",
            'player_count' => [1, 2, 3, 4, 5],
            'setup' => [
                'ocean_boards' => [
                    [
                        'id' => 1,
                        'name' => 'The Sea Star',
                        'position' => ['column' => 'C', 'zone' => 1],
                        'zone' => 1,
                        'is_random' => false,
                        'is_launch_zone' => true,
                    ],
                    [
                        'id' => 3,
                        'name' => 'Volcanic Island',
                        'position' => ['column' => 'B', 'zone' => 1],
                        'zone' => 1,
                        'is_random' => false,
                        'is_launch_zone' => false,
                    ],
                    [
                        'id' => null,
                        'name' => 'Random Board',
                        'position' => ['column' => 'D', 'zone' => 1],
                        'zone' => 1,
                        'is_random' => true,
                        'is_launch_zone' => false,
                    ],
                    [
                        'id' => 9,
                        'name' => 'The Looking Glass',
                        'position' => ['column' => 'C', 'zone' => 2],
                        'zone' => 2,
                        'is_random' => false,
                        'is_launch_zone' => false,
                    ],
                ],
                'special_rules' => [
                    'This mission has five columns. Place The Sea Star, Velvety Island, and The Looking Glass, and one random depth-1 zone as shown.',
                    'The Sea Star is the Launch zone; each player places one Vessel there and gains its Arrival bonus.',
                ],
                'max_depth' => 5,
                'max_columns' => 5,
            ],
            'impact_board' => [
                'rotation' => 30,
                'hexes' => $this->getImpactBoardHexes(),
            ],
            'goals' => [
                [
                    'id' => 1,
                    'title' => 'Discover',
                    'description' => '1 point per Sonar disc in the ocean',
                    'icon' => 'sonar',
                    'points' => [5, 3],
                    'type' => 'sonar_placement',
                    'cooperative_thresholds' => [
                        '1' => 8, '2' => 12, '3' => 15, '4' => 18, '5' => 20,
                    ],
                ],
                [
                    'id' => 2,
                    'title' => 'Journal',
                    'description' => '1 point per Journal disc in the ocean',
                    'icon' => 'journal',
                    'points' => [3, 1],
                    'type' => 'journal_placement',
                    'cooperative_thresholds' => [
                        '1' => 5, '2' => 8, '3' => 11, '4' => 13, '5' => 15,
                    ],
                ],
                [
                    'id' => 3,
                    'title' => 'Conserve',
                    'description' => '1 point per Conservation disc in the ocean',
                    'icon' => 'conserve',
                    'points' => [7, 4],
                    'type' => 'conservation_placement',
                    'cooperative_thresholds' => [
                        '1' => 6, '2' => 10, '3' => 14, '4' => 17, '5' => 20,
                    ],
                ],
            ],
            'cooperative_goals' => [
                'impact_board' => [
                    '1' => 20, '2' => 30, '3' => 45, '4' => 65, '5' => 90,
                ],
                'description' => 'Impact Board Goal',
            ],
            'image_path' => '/images/missions/mission-1.jpg',
            'infinite_hex_area' => [
                'x' => 674,
                'width' => 368,
                'y' => 1100,
                'height' => 454,
            ],
        ]);
    }

    /**
     * Get all impact board hexes for Mission 1
     */
    private function getImpactBoardHexes(): array
    {
        return [
            '0,0' => [
                'type' => 'entry', 'points' => 0, 'color' => 'blue',
                'rewards' => ['reputation'],
                'coordinates' => ['x' => 293, 'y' => 781],
                'qr' => ['q' => 0, 'r' => 0],
                'isStarter' => true,
            ],
            '0,1' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['reputation'],
                'coordinates' => ['x' => 395, 'y' => 962],
                'qr' => ['q' => 0, 'r' => 1],
            ],
            '1,0' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['reputation'],
                'coordinates' => ['x' => 500, 'y' => 781],
                'qr' => ['q' => 1, 'r' => 0],
            ],
            '-1,2' => [
                'type' => 'entry', 'points' => 0, 'color' => 'blue',
                'rewards' => ['reputation'],
                'coordinates' => ['x' => 293, 'y' => 1146],
                'qr' => ['q' => -1, 'r' => 2],
                'isStarter' => true,
            ],
            '0,2' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['inspiration'],
                'coordinates' => ['x' => 500, 'y' => 1143],
                'qr' => ['q' => 0, 'r' => 2],
            ],
            '1,1' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['inspiration'],
                'coordinates' => ['x' => 605, 'y' => 962],
                'qr' => ['q' => 1, 'r' => 1],
            ],
            '2,0' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 713, 'y' => 778],
                'qr' => ['q' => 2, 'r' => 0],
            ],
            '3,0' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 923, 'y' => 778],
                'qr' => ['q' => 3, 'r' => 0],
            ],
            '-2,4' => [
                'type' => 'entry', 'points' => 0, 'color' => 'blue',
                'rewards' => ['coordination'],
                'coordinates' => ['x' => 290, 'y' => 1507],
                'qr' => ['q' => -2, 'r' => 4],
                'isStarter' => true,
            ],
            '-1,4' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['coordination'],
                'coordinates' => ['x' => 500, 'y' => 1510],
                'qr' => ['q' => -1, 'r' => 4],
            ],
            '1,3' => [
                'type' => 'special', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 847, 'y' => 1329],
                'qr' => ['q' => 1, 'r' => 3],
                'isStarter' => false,
            ],
            '4,0' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 1135, 'y' => 778],
                'qr' => ['q' => 4, 'r' => 0],
            ],
            '-2,5' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['ingenuity'],
                'coordinates' => ['x' => 395, 'y' => 1691],
                'qr' => ['q' => -2, 'r' => 5],
            ],
            '-1,5' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['coordination'],
                'coordinates' => ['x' => 608, 'y' => 1691],
                'qr' => ['q' => -1, 'r' => 5],
            ],
            '2,3' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1025, 'y' => 1329],
                'qr' => ['q' => 2, 'r' => 3],
                'isInfinite' => true,
            ],
            '5,0' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['disc'],
                'coordinates' => ['x' => 1342, 'y' => 781],
                'qr' => ['q' => 5, 'r' => 0],
            ],
            '-3,6' => [
                'type' => 'entry', 'points' => 0, 'color' => 'blue',
                'rewards' => ['ingenuity'],
                'coordinates' => ['x' => 290, 'y' => 1871],
                'qr' => ['q' => -3, 'r' => 6],
                'isStarter' => true,
            ],
            '-2,6' => [
                'type' => 'standard', 'points' => 0, 'color' => 'blue',
                'rewards' => ['ingenuity'],
                'coordinates' => ['x' => 500, 'y' => 1874],
                'qr' => ['q' => -2, 'r' => 6],
            ],
            '-1,6' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['disc'],
                'coordinates' => ['x' => 710, 'y' => 1874],
                'qr' => ['q' => -1, 'r' => 6],
            ],
            '0,6' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 920, 'y' => 1874],
                'qr' => ['q' => 0, 'r' => 6],
            ],
            '3,3' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 1237, 'y' => 1326],
                'qr' => ['q' => 3, 'r' => 3],
            ],
            '6,0' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1552, 'y' => 778],
                'qr' => ['q' => 6, 'r' => 0],
            ],
            '1,6' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 1130, 'y' => 1874],
                'qr' => ['q' => 1, 'r' => 6],
            ],
            '4,3' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['disc'],
                'coordinates' => ['x' => 1447, 'y' => 1332],
                'qr' => ['q' => 4, 'r' => 3],
            ],
            '5,2' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['reputation'],
                'coordinates' => ['x' => 1555, 'y' => 1146],
                'qr' => ['q' => 5, 'r' => 2],
            ],
            '6,1' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1657, 'y' => 962],
                'qr' => ['q' => 6, 'r' => 1],
            ],
            '2,6' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 1342, 'y' => 1874],
                'qr' => ['q' => 2, 'r' => 6],
            ],
            '4,4' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['research'],
                'coordinates' => ['x' => 1558, 'y' => 1507],
                'qr' => ['q' => 4, 'r' => 4],
            ],
            '5,3' => [
                'type' => 'standard', 'points' => 1, 'color' => 'blue',
                'rewards' => ['disc'],
                'coordinates' => ['x' => 1657, 'y' => 1329],
                'qr' => ['q' => 5, 'r' => 3],
            ],
            '6,2' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1765, 'y' => 1143],
                'qr' => ['q' => 6, 'r' => 2],
            ],
            '3,6' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1552, 'y' => 1874],
                'qr' => ['q' => 3, 'r' => 6],
            ],
            '4,5' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1660, 'y' => 1688],
                'qr' => ['q' => 4, 'r' => 5],
            ],
            '5,4' => [
                'type' => 'standard', 'points' => 2, 'color' => 'blue',
                'rewards' => [],
                'coordinates' => ['x' => 1765, 'y' => 1510],
                'qr' => ['q' => 5, 'r' => 4],
            ],
        ];
    }

    // Mission-specific gameplay methods

    /**
     * Get the Mission instance
     */
    public function getMission(): Mission
    {
        return $this->mission;
    }

    /**
     * Mission 1 specific setup validation
     */
    public function validateSetup(Game $game): array
    {
        $errors = [];

        // Ensure The Sea Star is properly set as launch zone
        $seaStar = $this->mission->setup->oceanBoards->first(fn ($board) => $board->name === 'The Sea Star');
        if (! $seaStar || ! $seaStar->isLaunchZone()) {
            $errors[] = 'The Sea Star must be set as the launch zone';
        }

        // Validate that there's exactly one random board
        $randomBoards = $this->mission->setup->getRandomBoards();
        if ($randomBoards->count() !== 1) {
            $errors[] = 'Mission 1 requires exactly one random board';
        }

        // Ensure proper board positioning
        $positions = $this->mission->setup->oceanBoards->pluck('position.column')->toArray();
        $expectedColumns = ['B', 'C', 'D'];
        foreach ($expectedColumns as $column) {
            if (! in_array($column, $positions)) {
                $errors[] = "Missing board in column {$column}";
            }
        }

        return $errors;
    }

    /**
     * Calculate Mission 1 specific scoring
     */
    public function calculateTotalScore(Game $game): array
    {
        $scores = [
            'discover' => $this->calculateDiscoverScore($game),
            'journal' => $this->calculateJournalScore($game),
            'conserve' => $this->calculateConserveScore($game),
            'impact_board' => $this->calculateImpactBoardScore($game),
        ];

        $scores['total'] = array_sum($scores);

        return $scores;
    }

    /**
     * Mission 1: Simple scoring - 1 point per sonar disc
     */
    private function calculateDiscoverScore(Game $game): int
    {
        // In Mission 1, discovery is straightforward - count sonar discs
        // This would integrate with your existing game models
        return 0; // Placeholder - implement based on your Game model structure
    }

    /**
     * Mission 1: Simple scoring - 1 point per journal disc
     */
    private function calculateJournalScore(Game $game): int
    {
        // Count journal discs placed in ocean
        return 0; // Placeholder
    }

    /**
     * Mission 1: Simple scoring - 1 point per conservation disc
     */
    private function calculateConserveScore(Game $game): int
    {
        // Count conservation discs placed in ocean
        return 0; // Placeholder
    }

    /**
     * Calculate impact board scoring for Mission 1
     */
    private function calculateImpactBoardScore(Game $game): int
    {
        // Sum points from activated hexes on impact board
        return 0; // Placeholder
    }

    /**
     * Mission 1 specific hex placement rules
     */
    public function canPlaceMarkerOnHex(string $hexCoordinates, Game $game): bool
    {
        $hex = $this->mission->impactBoard->getHexByCoordinates($hexCoordinates);

        if (! $hex) {
            return false;
        }

        // Mission 1 is forgiving - most hexes allow placement
        if ($hex->type === HexType::ENTRY) {
            return true;
        }

        // For standard hexes, check if connected to an activated hex
        return $this->isConnectedToActivatedHex($hex, $game);
    }

    /**
     * Check if hex is connected to an already activated hex
     */
    private function isConnectedToActivatedHex(ImpactHex $hex, Game $game): bool
    {
        $adjacentHexes = $this->mission->impactBoard->getAdjacentHexes($hex);

        // Check if any adjacent hex is already activated
        // This would check against your game state
        return true; // Placeholder - implement based on your game state structure
    }

    /**
     * Get Mission 1 specific rewards breakdown
     */
    public function getRewardsAnalysis(): array
    {
        return [
            'reputation_hexes' => $this->mission->impactBoard->getHexesByReward('reputation')->count(),
            'research_hexes' => $this->mission->impactBoard->getHexesByReward('research')->count(),
            'inspiration_hexes' => $this->mission->impactBoard->getHexesByReward('inspiration')->count(),
            'coordination_hexes' => $this->mission->impactBoard->getHexesByReward('coordination')->count(),
            'ingenuity_hexes' => $this->mission->impactBoard->getHexesByReward('ingenuity')->count(),
            'disc_hexes' => $this->mission->impactBoard->getHexesByReward('disc')->count(),
            'total_points_available' => $this->mission->impactBoard->calculateTotalPoints(),
        ];
    }

    /**
     * Get cooperative thresholds for current player count
     */
    public function getCooperativeThresholds(int $playerCount): array
    {
        return [
            'impact_board' => $this->mission->cooperativeGoals->getThresholdForPlayerCount($playerCount),
            'discover' => $this->mission->goals->first(fn ($g) => $g->type === GoalType::SONAR_PLACEMENT)?->getThresholdForPlayerCount($playerCount) ?? 0,
            'journal' => $this->mission->goals->first(fn ($g) => $g->type === GoalType::JOURNAL_PLACEMENT)?->getThresholdForPlayerCount($playerCount) ?? 0,
            'conserve' => $this->mission->goals->first(fn ($g) => $g->type === GoalType::CONSERVATION_PLACEMENT)?->getThresholdForPlayerCount($playerCount) ?? 0,
        ];
    }
}
