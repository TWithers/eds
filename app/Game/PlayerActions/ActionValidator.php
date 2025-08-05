<?php

namespace App\Game\PlayerActions;

use App\Enums\Action;
use App\Models\DefaultSpecialist;
use App\Models\Specialist;
use App\States\PlayerState;

class ActionValidator
{
    public function hasRequiredDiscs(PlayerState $playerState, ActionRequirement $requirement): bool
    {
        $availableDiscs = $playerState->staging_discs;
        $availableResearch = $playerState->research;
        
        return $requirement->canAfford($availableDiscs, $availableResearch);
    }

    public function canSpecialistPerformAction(array $specialist, Action $action, PlayerState $playerState): bool
    {
        // Support both 'activated' and 'is_activated' field names for compatibility
        $isActivated = $specialist['activated'] ?? $specialist['is_activated'] ?? false;
        if ($isActivated) {
            return false;
        }

        $specialistActions = $this->loadSpecialistActions($specialist);
        if (!in_array($action->value, $specialistActions)) {
            return false;
        }

        return true;
    }

    public function hasVesselOnBoard(PlayerState $playerState, int $oceanBoardId): bool
    {
        foreach ($playerState->vessels as $vessel) {
            if ($vessel['ocean_board_id'] === $oceanBoardId && $vessel['launched']) {
                return true;
            }
        }

        return false;
    }

    public function hasAvailableJournalSpaces(array $journal): bool
    {
        $usedSpaces = $journal['used_spaces'] ?? 0;
        $totalSpaces = $journal['total_spaces'] ?? 4;
        
        return $usedSpaces < $totalSpaces;
    }

    public function canAffordResearchCost(PlayerState $playerState, ?int $researchCost): bool
    {
        if ($researchCost === null) {
            return true;
        }

        $availableResearch = $playerState->research ?? 0;
        return $availableResearch >= $researchCost;
    }

    public function isSpecialistAvailable(array $specialist): bool
    {
        // Support both 'activated' and 'is_activated' field names for compatibility
        $isActivated = $specialist['activated'] ?? $specialist['is_activated'] ?? false;
        return !$isActivated;
    }

    public function hasSpecialistWithAction(PlayerState $playerState, Action $action): bool
    {
        foreach ($playerState->specialists as $specialist) {
            if ($this->canSpecialistPerformAction($specialist, $action, $playerState)) {
                return true;
            }
        }

        return false;
    }

    public function getAvailableSpecialistsForAction(PlayerState $playerState, Action $action): array
    {
        $availableSpecialists = [];

        foreach ($playerState->specialists as $specialist) {
            if ($this->canSpecialistPerformAction($specialist, $action, $playerState)) {
                $availableSpecialists[] = $specialist;
            }
        }

        return $availableSpecialists;
    }

    public function validateActionRequirement(PlayerState $playerState, ActionRequirement $requirement): array
    {
        $validationResults = [
            'valid' => true,
            'errors' => [],
        ];

        if (!$this->hasRequiredDiscs($playerState, $requirement)) {
            $validationResults['valid'] = false;
            $validationResults['errors'][] = 'Insufficient discs available';
        }

        if ($requirement->requiresSpecialist()) {
            $specialistId = $requirement->getRequiredSpecialistId();
            $specialist = collect($playerState->specialists)->firstWhere('id', $specialistId);
            
            if (!$specialist) {
                $validationResults['valid'] = false;
                $validationResults['errors'][] = 'Required specialist not found';
            } elseif (!$this->isSpecialistAvailable($specialist)) {
                $validationResults['valid'] = false;
                $validationResults['errors'][] = 'Required specialist is not available';
            } elseif (!$this->canSpecialistPerformAction($specialist, $requirement->action, $playerState)) {
                $validationResults['valid'] = false;
                $validationResults['errors'][] = 'Specialist cannot perform this action';
            }
        }

        if (!$this->canAffordResearchCost($playerState, $requirement->researchCost)) {
            $validationResults['valid'] = false;
            $validationResults['errors'][] = 'Insufficient research to afford this action';
        }

        return $validationResults;
    }

    public function getDiscCount(PlayerState $playerState): int
    {
        return $playerState->staging_discs;
    }

    public function getResearchCount(PlayerState $playerState): int
    {
        return $playerState->research;
    }

    public function getLaunchedVessels(PlayerState $playerState): array
    {
        $launchedVessels = [];

        foreach ($playerState->vessels as $index => $vessel) {
            if ($vessel['launched'] && $vessel['ocean_board_id']) {
                $launchedVessels[] = array_merge($vessel, ['index' => $index]);
            }
        }

        return $launchedVessels;
    }

    public function getAvailableSpecialists(PlayerState $playerState): array
    {
        $availableSpecialists = [];

        foreach ($playerState->specialists as $specialist) {
            if ($this->isSpecialistAvailable($specialist)) {
                $availableSpecialists[] = $specialist;
            }
        }

        return $availableSpecialists;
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
}