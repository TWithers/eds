<?php

namespace App\Services\Game;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\ImpactBoardState;
use App\Models\PlayerImpactMarker;

/**
 * Impact Board Service
 *
 * Handles impact token placement on hexagonal mission boards
 */
class ImpactBoardService
{
    /**
     * Get the current impact board state for a game
     */
    public function getBoardState(Game $game): array
    {
        $boardState = $game->impactBoardState;

        if (! $boardState) {
            // Initialize board state if it doesn't exist
            $boardState = $this->initializeBoardState($game);
        }

        return [
            'board_data' => $boardState->hex_positions,
            'available_rewards' => $boardState->available_rewards,
            'player_markers' => $this->getPlayerMarkers($game),
        ];
    }

    /**
     * Initialize impact board state for a game
     */
    public function initializeBoardState(Game $game): ImpactBoardState
    {
        $missionData = $this->loadMissionData($game->scenario);

        $boardState = ImpactBoardState::create([
            'game_id' => $game->id,
            'hex_positions' => $missionData['hexes'],
            'available_rewards' => $missionData['rewards'] ?? [],
        ]);

        return $boardState;
    }

    /**
     * Load mission-specific impact board data
     */
    protected function loadMissionData(int $scenario): array
    {
        $filePath = resource_path("data/missions/mission-{$scenario}-impact-board.json");

        if (! file_exists($filePath)) {
            throw new \Exception("Mission {$scenario} impact board data not found");
        }

        return json_decode(file_get_contents($filePath), true);
    }

    /**
     * Get all player markers on the impact board
     */
    protected function getPlayerMarkers(Game $game): array
    {
        $markers = PlayerImpactMarker::where('game_id', $game->id)
            ->with('gamePlayer')
            ->get()
            ->groupBy('hex_position')
            ->map(function ($markersInHex) {
                return $markersInHex->map(function ($marker) {
                    return [
                        'player_id' => $marker->game_player_id,
                        'player_color' => $marker->gamePlayer->player_color,
                        'placement_round' => $marker->placement_round,
                    ];
                });
            })
            ->toArray();

        return $markers;
    }

    /**
     * Attempt to place an impact marker for a player
     */
    public function placeImpactMarker(GamePlayer $player, array $hex): array
    {
        $hexString = HexCoordinateSystem::hexToString($hex);

        // Validate hex coordinates
        if (! HexCoordinateSystem::isValidHex($hex)) {
            return ['success' => false, 'error' => 'Invalid hex coordinates'];
        }

        // Check if hex exists on this mission's board
        if (! $this->hexExistsOnBoard($player->game, $hex)) {
            return ['success' => false, 'error' => 'Hex does not exist on this mission board'];
        }

        // Check placement rules
        $validationResult = $this->validatePlacement($player, $hex);
        if (! $validationResult['valid']) {
            return ['success' => false, 'error' => $validationResult['error']];
        }

        // Place the marker
        $marker = PlayerImpactMarker::create([
            'game_player_id' => $player->id,
            'hex_position' => $hexString,
            'placement_round' => $player->game->current_round,
        ]);

        // Process any immediate rewards from this hex
        $this->processHexRewards($player, $hex);

        return ['success' => true, 'marker_id' => $marker->id];
    }

    /**
     * Check if a hex exists on the mission board
     */
    protected function hexExistsOnBoard(Game $game, array $hex): bool
    {
        $boardState = $game->impactBoardState;

        if (! $boardState) {
            return false;
        }

        $hexString = HexCoordinateSystem::hexToString($hex);

        return isset($boardState->hex_positions[$hexString]);
    }

    /**
     * Validate impact marker placement
     */
    protected function validatePlacement(GamePlayer $player, array $hex): array
    {
        $game = $player->game;
        $hexString = HexCoordinateSystem::hexToString($hex);

        // Check if player has any existing markers
        $existingMarkers = PlayerImpactMarker::where('game_player_id', $player->id)->get();

        if ($existingMarkers->isEmpty()) {
            // First placement - must be at an entry point
            if (! $this->isEntryPoint($game, $hex)) {
                return ['valid' => false, 'error' => 'First marker must be placed at an entry point'];
            }
        } else {
            // Subsequent placements - must be adjacent to existing marker
            if (! $this->isAdjacentToPlayerMarker($player, $hex)) {
                return ['valid' => false, 'error' => 'Marker must be adjacent to your existing markers'];
            }
        }

        // Check if hex is already occupied by this player
        $existingInHex = PlayerImpactMarker::where('game_player_id', $player->id)
            ->where('hex_position', $hexString)
            ->exists();

        if ($existingInHex) {
            return ['valid' => false, 'error' => 'You already have a marker in this hex'];
        }

        return ['valid' => true];
    }

    /**
     * Check if a hex is an entry point for the mission
     */
    protected function isEntryPoint(Game $game, array $hex): bool
    {
        $boardState = $game->impactBoardState;
        $hexString = HexCoordinateSystem::hexToString($hex);

        $hexData = $boardState->hex_positions[$hexString] ?? null;

        return $hexData && ($hexData['is_entry_point'] ?? false);
    }

    /**
     * Check if a hex is adjacent to any of the player's existing markers
     */
    protected function isAdjacentToPlayerMarker(GamePlayer $player, array $hex): bool
    {
        $existingMarkers = PlayerImpactMarker::where('game_player_id', $player->id)->get();

        foreach ($existingMarkers as $marker) {
            $existingHex = HexCoordinateSystem::stringToHex($marker->hex_position);

            if (HexCoordinateSystem::areAdjacent($hex, $existingHex)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Process any immediate rewards from placing a marker in this hex
     */
    protected function processHexRewards(GamePlayer $player, array $hex): void
    {
        $boardState = $player->game->impactBoardState;
        $hexString = HexCoordinateSystem::hexToString($hex);

        $hexData = $boardState->hex_positions[$hexString] ?? null;

        if (! $hexData || ! isset($hexData['rewards'])) {
            return;
        }

        foreach ($hexData['rewards'] as $reward) {
            $this->grantReward($player, $reward);
        }
    }

    /**
     * Grant a reward to a player
     */
    protected function grantReward(GamePlayer $player, array $reward): void
    {
        $attributes = $player->attributes;

        switch ($reward['type']) {
            case 'reputation':
                $attributes->reputation += $reward['quantity'];
                break;
            case 'inspiration':
                $attributes->inspiration += $reward['quantity'];
                break;
            case 'coordination':
                $attributes->coordination += $reward['quantity'];
                break;
            case 'ingenuity':
                $attributes->ingenuity += $reward['quantity'];
                break;
            case 'research':
                $attributes->research += $reward['quantity'];
                break;
        }

        $attributes->save();
    }

    /**
     * Calculate end-game scoring for impact board
     */
    public function calculateImpactScore(GamePlayer $player): int
    {
        $markers = PlayerImpactMarker::where('game_player_id', $player->id)->get();
        $boardState = $player->game->impactBoardState;
        $score = 0;

        foreach ($markers as $marker) {
            $hexData = $boardState->hex_positions[$marker->hex_position] ?? null;

            if ($hexData && isset($hexData['points'])) {
                $score += $hexData['points'];
            }
        }

        return $score;
    }

    /**
     * Get all reachable hexes for a player (for UI highlighting)
     */
    public function getReachableHexes(GamePlayer $player): array
    {
        $existingMarkers = PlayerImpactMarker::where('game_player_id', $player->id)->get();
        $boardState = $player->game->impactBoardState;

        if ($existingMarkers->isEmpty()) {
            // Return all entry points
            $entryPoints = [];
            foreach ($boardState->hex_positions as $hexString => $hexData) {
                if ($hexData['is_entry_point'] ?? false) {
                    $entryPoints[] = HexCoordinateSystem::stringToHex($hexString);
                }
            }

            return $entryPoints;
        }

        // Return all hexes adjacent to existing markers
        $reachable = [];
        foreach ($existingMarkers as $marker) {
            $existingHex = HexCoordinateSystem::stringToHex($marker->hex_position);
            $neighbors = HexCoordinateSystem::neighbors($existingHex);

            foreach ($neighbors as $neighbor) {
                $neighborString = HexCoordinateSystem::hexToString($neighbor);

                // Check if neighbor exists on board and isn't already occupied by this player
                if (isset($boardState->hex_positions[$neighborString])) {
                    $alreadyOccupied = PlayerImpactMarker::where('game_player_id', $player->id)
                        ->where('hex_position', $neighborString)
                        ->exists();

                    if (! $alreadyOccupied) {
                        $reachable[] = $neighbor;
                    }
                }
            }
        }

        return array_unique($reachable, SORT_REGULAR);
    }
}
