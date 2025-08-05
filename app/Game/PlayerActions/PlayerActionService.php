<?php

namespace App\Game\PlayerActions;

use App\Enums\Action;
use App\Models\ActivationDisc;
use App\Models\DefaultOceanBoard;
use App\Models\DefaultSpecialist;
use App\Models\OceanBoard;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Support\Collection;
use Thunk\Verbs\Facades\Verbs;

class PlayerActionService
{
    private ActionValidator $validator;

    public function __construct(ActionValidator $validator = null)
    {
        $this->validator = $validator ?? new ActionValidator();
    }

    public function getAvailableActions(string $playerId, string $gameId = null): array
    {
        $playerState = $this->getPlayerState($playerId);
        if (!$playerState) {
            return [];
        }
        
        // If gameId is provided, use it directly, otherwise try to get from player
        if ($gameId) {
            $gameState = $this->getGameStateById($gameId);
        } else {
            $gameState = $this->getGameState($playerId);
        }
        
        if (!$gameState) {
            return [];
        }

        $availableActions = [];

        $specialistActions = $this->getSpecialistActions($playerState, $gameState);
        $availableActions = array_merge(
            $availableActions,
            $specialistActions
        );

        $journalActions = $this->getJournalActions($playerState, $gameState);
        $availableActions = array_merge(
            $availableActions,
            $journalActions
        );

        return $availableActions;
    }

    public function getActionsForSpecialist(string $playerId, string $specialistId, string $gameId = null): array
    {
        $playerState = $this->getPlayerState($playerId);
        $gameState = $gameId ? $this->getGameStateById($gameId) : null;
        
        if (!$playerState) {
            return [];
        }

        $specialist = collect($playerState->specialists)->firstWhere('id', $specialistId);
        if (!$specialist) {
            return [];
        }

        return $this->getActionsForSpecialistData($specialist, $playerState, $gameState);
    }

    public function getActionsForBoard(string $playerId, string $oceanBoardId, string $gameId = null): array
    {
        $playerState = $this->getPlayerState($playerId);
        $gameState = $gameId ? $this->getGameStateById($gameId) : null;
        
        if (!$playerState) {
            return [];
        }

        $vessel = collect($playerState->vessels)->firstWhere('ocean_board_id', $oceanBoardId);
        if (!$vessel) {
            return [];
        }

        $oceanBoard = OceanBoard::find($oceanBoardId);
        if (!$oceanBoard || !$oceanBoard->defaultBoard) {
            return [];
        }

        $defaultBoard = $oceanBoard->defaultBoard;

        $availableActions = [];

        foreach ($defaultBoard->features as $feature) {
            // For sonar actions, check if this feature is available in the sequence
            if ($feature->type === Action::Sonar && !$this->isSonarFeatureAvailable($feature, $defaultBoard, $oceanBoardId)) {
                continue;
            }
            
            foreach ($playerState->specialists as $specialist) {
                if ($this->validator->canSpecialistPerformAction($specialist, $feature->type, $playerState)) {
                    $requirement = ActionRequirement::fromFeature($feature, $specialist);
                    
                    if ($this->validator->hasRequiredDiscs($playerState, $requirement)) {
                        $availableActions[] = new AvailableAction(
                            $feature->type,
                            $requirement,
                            $oceanBoardId,
                            $feature->coordinates,
                            $specialist['id'],
                            $feature
                        );
                    }
                }
            }
        }

        return $availableActions;
    }

    public function getActionsForJournal(string $playerId, string $journalId, string $gameId = null): array
    {
        $playerState = $this->getPlayerState($playerId);
        $gameState = $gameId ? $this->getGameStateById($gameId) : null;
        
        if (!$playerState) {
            return [];
        }

        $journal = collect($playerState->journals)->firstWhere('id', $journalId);
        if (!$journal || !$this->validator->hasAvailableJournalSpaces($journal)) {
            return [];
        }

        $availableActions = [];

        foreach ($journal['available_actions'] ?? [] as $actionData) {
            $action = Action::from($actionData['type']);
            $requirement = ActionRequirement::fromJournal($actionData);
            
            if ($this->validator->hasRequiredDiscs($playerState, $requirement)) {
                $availableActions[] = new AvailableAction(
                    $action,
                    $requirement,
                    null,
                    null,
                    null,
                    $actionData
                );
            }
        }

        return $availableActions;
    }

    public function getSpecialistsForAction(string $playerId, string $oceanBoardId, int $featureId, string $gameId = null): array
    {
        $playerState = $this->getPlayerState($playerId);
        $gameState = $gameId ? $this->getGameStateById($gameId) : null;
        
        if (!$playerState) {
            return [];
        }

        $vessel = collect($playerState->vessels)->firstWhere('ocean_board_id', $oceanBoardId);
        if (!$vessel) {
            return [];
        }

        $oceanBoard = OceanBoard::find($oceanBoardId);
        if (!$oceanBoard || !$oceanBoard->defaultBoard) {
            return [];
        }

        $defaultBoard = $oceanBoard->defaultBoard;
        $feature = $defaultBoard->features->firstWhere('id', $featureId);
        if (!$feature) {
            return [];
        }

        $specialists = [];

        foreach ($playerState->specialists as $specialist) {
            if ($this->validator->canSpecialistPerformAction($specialist, $feature->type, $playerState)) {
                $requirement = ActionRequirement::fromFeature($feature, $specialist);
                
                if ($this->validator->hasRequiredDiscs($playerState, $requirement)) {
                    $specialists[] = $specialist;
                }
            }
        }

        return $specialists;
    }

    private function getSpecialistActions(PlayerState $playerState, ?GameState $gameState): array
    {
        $availableActions = [];

        foreach ($playerState->specialists as $specialist) {
            $availableActions = array_merge(
                $availableActions,
                $this->getActionsForSpecialistData($specialist, $playerState, $gameState)
            );
        }

        return $availableActions;
    }

    private function getActionsForSpecialistData(array $specialist, PlayerState $playerState, ?GameState $gameState): array
    {
        // Support both 'activated' and 'is_activated' field names for compatibility
        $isActivated = $specialist['activated'] ?? $specialist['is_activated'] ?? false;
        if ($isActivated) {
            return [];
        }

        $availableActions = [];
        $specialistActions = $this->loadSpecialistActions($specialist);

        foreach ($specialistActions as $actionString) {
            $action = Action::from($actionString);
            
            foreach ($playerState->vessels as $vesselKey => $vessel) {
                if (!$vessel['ocean_board_id']) {
                    continue;
                }

                $oceanBoard = OceanBoard::find($vessel['ocean_board_id']);
                if (!$oceanBoard || !$oceanBoard->defaultBoard) {
                    continue;
                }

                $defaultBoard = $oceanBoard->defaultBoard;

                foreach ($defaultBoard->features as $feature) {
                    if ($feature->type === $action) {
                        // For sonar actions, check if this feature is available in the sequence
                        if ($action === Action::Sonar && !$this->isSonarFeatureAvailable($feature, $defaultBoard, $vessel['ocean_board_id'])) {
                            continue;
                        }
                        
                        $requirement = ActionRequirement::fromFeature($feature, $specialist);
                        
                        if ($this->validator->hasRequiredDiscs($playerState, $requirement)) {
                            $availableActions[] = new AvailableAction(
                                $action,
                                $requirement,
                                $vessel['ocean_board_id'],
                                $feature->coordinates,
                                $specialist['id'],
                                $feature
                            );
                        }
                    }
                }
            }
        }

        return $availableActions;
    }

    private function getJournalActions(PlayerState $playerState, ?GameState $gameState): array
    {
        $availableActions = [];

        foreach ($playerState->journals as $journal) {
            $availableActions = array_merge(
                $availableActions,
                $this->getActionsForJournal($playerState->id, $journal['id'], $gameState?->id)
            );
        }

        return $availableActions;
    }

    private function getPlayerState(string $playerId): ?PlayerState
    {
        try {
            return PlayerState::load($playerId);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getGameState(string $playerId): ?GameState
    {
        $playerState = $this->getPlayerState($playerId);
        if (!$playerState) {
            return null;
        }

        try {
            // PlayerState doesn't have game_id, so this will always fail
            // This method is kept for backward compatibility but shouldn't be used
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    private function getGameStateById(string $gameId): ?GameState
    {
        try {
            return GameState::load($gameId);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function loadSpecialistActions(array $specialist): array
    {
        // If actions are already loaded in the array, use them
        if (isset($specialist['actions']) && is_array($specialist['actions'])) {
            return $specialist['actions'];
        }

        // Otherwise, load from DefaultSpecialist model using specialist_id
        $specialistId = $specialist['specialist_id'] ?? null;
        if ($specialistId === null) {
            return [];
        }

        $defaultSpecialist = DefaultSpecialist::find($specialistId);
        if (!$defaultSpecialist) {
            return [];
        }

        // Support both 'promoted' and 'is_promoted' field names for compatibility
        $isPromoted = $specialist['promoted'] ?? $specialist['is_promoted'] ?? false;
        
        if ($isPromoted) {
            return $defaultSpecialist->promotion_actions->map(fn($action) => $action->value)->toArray();
        } else {
            return $defaultSpecialist->actions->map(fn($action) => $action->value)->toArray();
        }
    }

    private function isSonarFeatureAvailable($feature, $defaultBoard, string $oceanBoardId): bool
    {
        // Get all sonar groups for this ocean board
        $sonarGroups = $defaultBoard->sonar_groups;
        
        // Find which sonar group this feature belongs to
        $featureGroup = null;
        foreach ($sonarGroups as $group) {
            if (in_array($feature->id, $group)) {
                $featureGroup = $group;
                break;
            }
        }
        
        // If this feature is not in any sonar group, it's available
        if (!$featureGroup) {
            return true;
        }
        
        // Get completed features (activation discs) on this ocean board
        $completedFeatures = ActivationDisc::where('ocean_board_id', $oceanBoardId)
            ->pluck('action_index')
            ->toArray();
        
        // Find the position of this feature in its group
        $featurePosition = array_search($feature->id, $featureGroup);
        
        // Check if all previous features in the group are completed
        for ($i = 0; $i < $featurePosition; $i++) {
            $previousFeatureId = $featureGroup[$i];
            if (!in_array($previousFeatureId, $completedFeatures)) {
                return false; // Previous feature not completed
            }
        }
        
        // Check if this feature is already completed
        if (in_array($feature->id, $completedFeatures)) {
            return false; // Already completed
        }
        
        return true; // Available to be completed
    }
}