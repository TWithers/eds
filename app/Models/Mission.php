<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class Mission extends Model
{
    use Sushi;

    protected $guarded = [];

    protected function casts()
    {
        return [
            'id' => 'integer',
            'player_count' => 'array',
            'setup' => 'array',
            'goals' => 'array',
            'cooperative_goals' => 'array',
            'impact_board' => 'array',
        ];
    }

    public function getRows(): array
    {
        $jsonPath = resource_path('data/missions.json');

        if (! file_exists($jsonPath)) {
            return [];
        }

        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);

        return array_map(function ($mission) {
            // Convert arrays to JSON strings for database storage
            $mission['player_count'] = json_encode($mission['player_count'] ?? []);
            $mission['setup'] = json_encode($mission['setup'] ?? []);
            $mission['goals'] = json_encode($mission['goals'] ?? []);
            $mission['cooperative_goals'] = json_encode($mission['cooperative_goals'] ?? []);
            $mission['impact_board'] = json_encode($mission['impact_board'] ?? []);

            return $mission;
        }, $data ?? []);
    }

    /**
     * Get the ocean boards setup for this mission
     */
    public function getOceanBoardsSetup(): array
    {
        return $this->setup['ocean_boards'] ?? [];
    }

    /**
     * Get the starting ocean boards for this mission with DefaultOceanBoard data
     */
    public function getStartingOceanBoards(): array
    {
        $setup = $this->getOceanBoardsSetup();
        $boards = [];

        foreach ($setup as $boardConfig) {
            if ($boardConfig['is_random'] && $boardConfig['id'] === null) {
                // For random boards, select one from the appropriate zone
                $availableBoards = DefaultOceanBoard::where('zone', $boardConfig['zone'])
                    ->where('board_type', '!=', 'starting')
                    ->get();
                
                if ($availableBoards->isNotEmpty()) {
                    $randomBoard = $availableBoards->random();
                    $boards[] = [
                        'board' => $randomBoard,
                        'position' => $boardConfig['position'],
                        'zone' => $boardConfig['zone']
                    ];
                }
            } else {
                // For fixed boards, get the specific board
                $board = DefaultOceanBoard::find($boardConfig['id']);
                if ($board) {
                    $boards[] = [
                        'board' => $board,
                        'position' => $boardConfig['position'],
                        'zone' => $boardConfig['zone']
                    ];
                }
            }
        }

        return $boards;
    }
}