<?php

namespace App\Services\Game;

use App\Models\Game;
use App\Models\GameOceanBoard;
use App\Models\GamePlayer;
use App\Services\Game\Exceptions\GameException;

class NavigationService
{
    public function __construct(
        private Game $game
    ) {}

    /**
     * Get all valid destinations for a vessel from its current position
     */
    public function getValidDestinations(GamePlayer $player, int $vesselNumber): array
    {
        $vessels = $player->resources->getVesselPositions();
        $vesselKey = "vessel_{$vesselNumber}";

        if (! isset($vessels[$vesselKey]) || ! ($vessels[$vesselKey]['active'] ?? false)) {
            throw new GameException('Vessel not found or not active');
        }

        $currentBoard = $vessels[$vesselKey]['board'];
        $technologyLevel = $player->playerAttributes->getTechnologyLevel($player->playerAttributes->ingenuity);

        // Get all placed ocean boards in the game
        $allBoards = $this->game->oceanBoards()->with('oceanBoard')->get();

        $validDestinations = [];

        foreach ($allBoards as $gameBoard) {
            $boardKey = $this->getBoardKey($gameBoard);

            // Skip current board
            if ($boardKey === $currentBoard) {
                continue;
            }

            // Check if destination depth is valid
            if ($gameBoard->oceanBoard->depth > $technologyLevel) {
                continue;
            }

            // Find path from current board to this board
            $path = $this->findPath($currentBoard, $boardKey, $technologyLevel, $allBoards);

            if ($path && count($path) - 1 <= $technologyLevel) { // -1 because path includes start
                $validDestinations[$boardKey] = [
                    'board_name' => $gameBoard->oceanBoard->name,
                    'position' => [$gameBoard->position_x, $gameBoard->position_y],
                    'depth' => $gameBoard->oceanBoard->depth,
                    'movement_cost' => count($path) - 1,
                    'path' => $path,
                    'arrival_bonus' => $gameBoard->oceanBoard->features['arrival_bonus'] ?? [],
                ];
            }
        }

        return $validDestinations;
    }

    /**
     * Move a vessel to a new location
     */
    public function moveVessel(
        GamePlayer $player,
        int $vesselNumber,
        string $destinationBoard
    ): array {
        $validDestinations = $this->getValidDestinations($player, $vesselNumber);

        if (! isset($validDestinations[$destinationBoard])) {
            throw new GameException('Invalid destination or insufficient movement points');
        }

        $destination = $validDestinations[$destinationBoard];

        // Update vessel position
        $vessels = $player->resources->getVesselPositions();
        $vesselKey = "vessel_{$vesselNumber}";
        $oldBoard = $vessels[$vesselKey]['board'];

        $vessels[$vesselKey]['board'] = $destinationBoard;
        $vessels[$vesselKey]['position'] = $destination['position'];

        $player->resources->update(['vessels_data' => $vessels]);

        // Apply arrival bonus
        $bonusesApplied = $this->applyArrivalBonus($player, $destination['arrival_bonus']);

        return [
            'vessel_number' => $vesselNumber,
            'from_board' => $oldBoard,
            'to_board' => $destinationBoard,
            'board_name' => $destination['board_name'],
            'movement_cost' => $destination['movement_cost'],
            'path' => $destination['path'],
            'arrival_bonus' => $bonusesApplied,
        ];
    }

    /**
     * Find the shortest path between two boards using BFS
     */
    private function findPath(string $start, string $end, int $maxDepth, $allBoards): ?array
    {
        // Create adjacency map
        $adjacencyMap = $this->buildAdjacencyMap($allBoards, $maxDepth);

        if (! isset($adjacencyMap[$start]) || ! isset($adjacencyMap[$end])) {
            return null;
        }

        // BFS to find shortest path
        $queue = [[$start]];
        $visited = [$start => true];

        while (! empty($queue)) {
            $path = array_shift($queue);
            $current = end($path);

            if ($current === $end) {
                return $path;
            }

            foreach ($adjacencyMap[$current] ?? [] as $neighbor) {
                if (! isset($visited[$neighbor])) {
                    $visited[$neighbor] = true;
                    $newPath = $path;
                    $newPath[] = $neighbor;
                    $queue[] = $newPath;
                }
            }
        }

        return null; // No path found
    }

    /**
     * Build adjacency map of connected ocean boards
     */
    private function buildAdjacencyMap($allBoards, int $maxDepth): array
    {
        $adjacencyMap = [];
        $boardPositions = [];

        // Map board positions
        foreach ($allBoards as $gameBoard) {
            if ($gameBoard->oceanBoard->depth <= $maxDepth) {
                $boardKey = $this->getBoardKey($gameBoard);
                $boardPositions[$boardKey] = [
                    'x' => $gameBoard->position_x,
                    'y' => $gameBoard->position_y,
                    'depth' => $gameBoard->oceanBoard->depth,
                ];
                $adjacencyMap[$boardKey] = [];
            }
        }

        // Find adjacent boards (orthogonal neighbors)
        foreach ($boardPositions as $boardKey1 => $pos1) {
            foreach ($boardPositions as $boardKey2 => $pos2) {
                if ($boardKey1 === $boardKey2) {
                    continue;
                }

                // Check if boards are orthogonally adjacent
                $xDiff = abs($pos1['x'] - $pos2['x']);
                $yDiff = abs($pos1['y'] - $pos2['y']);

                if (($xDiff === 1 && $yDiff === 0) || ($xDiff === 0 && $yDiff === 1)) {
                    $adjacencyMap[$boardKey1][] = $boardKey2;
                }
            }
        }

        return $adjacencyMap;
    }

    /**
     * Get board key from GameOceanBoard
     */
    private function getBoardKey(GameOceanBoard $gameBoard): string
    {
        $name = $gameBoard->oceanBoard->name;
        // Convert to lowercase and replace spaces with underscores
        $key = strtolower(str_replace(' ', '_', $name));
        // Remove "the_" prefix if present
        $key = preg_replace('/^the_/', '', $key);

        return $key;
    }

    /**
     * Apply arrival bonus to player
     */
    private function applyArrivalBonus(GamePlayer $player, array $arrivalBonus): array
    {
        $bonusesApplied = [];

        foreach ($arrivalBonus as $bonusType => $bonusValue) {
            switch ($bonusType) {
                case 'research':
                    $player->playerAttributes->addResearch($bonusValue);
                    $bonusesApplied[$bonusType] = $bonusValue;
                    break;
                case 'reputation':
                case 'inspiration':
                case 'coordination':
                case 'ingenuity':
                    $player->playerAttributes->increaseAttribute($bonusType, $bonusValue);
                    $bonusesApplied[$bonusType] = $bonusValue;
                    break;
                case 'impact_points':
                    $player->playerAttributes->addImpactPoints($bonusValue);
                    $bonusesApplied[$bonusType] = $bonusValue;
                    break;
            }
        }

        return $bonusesApplied;
    }

    /**
     * Get vessel positions for display
     */
    public function getVesselPositions(GamePlayer $player): array
    {
        $vessels = $player->resources->getVesselPositions();
        $activeVessels = [];

        foreach ($vessels as $vesselKey => $vesselData) {
            if ($vesselData['active'] ?? false) {
                $vesselNumber = (int) str_replace('vessel_', '', $vesselKey);
                $activeVessels[$vesselNumber] = [
                    'board' => $vesselData['board'],
                    'position' => $vesselData['position'],
                    'can_move' => true, // TODO: Add conditions for when vessels can't move
                ];
            }
        }

        return $activeVessels;
    }
}
