<?php

namespace App\Services\Game;

use App\Models\Game;
use App\Models\GameOceanBoard;
use App\Models\GamePlayer;
use App\Models\PlayerSpecialist;
use App\Models\Specialist;
use App\Services\Game\Exceptions\GameException;

class ActionHandler
{
    public function __construct(
        private Game $game
    ) {}

    /**
     * Recruit a specialist during preparation phase
     */
    public function recruitSpecialist(GamePlayer $player, int $trayId): PlayerSpecialist
    {
        if ($this->game->current_phase !== 'preparation') {
            throw new GameException('Can only recruit specialists during preparation phase');
        }

        // Check if player has already recruited this round
        $recruitedThisRound = $player->actions()
            ->where('action_type', 'recruit_specialist')
            ->where('round_number', $this->game->current_round)
            ->exists();

        if ($recruitedThisRound) {
            throw new GameException('Can only recruit one specialist per round');
        }

        // Find the specialist in the tray
        $traySlot = $this->game->specialistTray()
            ->where('id', $trayId)
            ->where('is_available', true)
            ->with('specialist')
            ->first();

        if (! $traySlot) {
            throw new GameException('Specialist not available or already recruited');
        }

        $specialist = $traySlot->specialist;

        // Check if player can afford the specialist
        if (! $player->playerAttributes->canRecruitSpecialist($specialist)) {
            throw new GameException('Player does not meet requirements for this specialist');
        }

        // Mark specialist as recruited in the tray
        $traySlot->recruit($player);

        // Create the player specialist
        $playerSpecialist = $player->specialists()->create([
            'specialist_id' => $specialist->id,
            'is_senior' => false,
            'is_in_staging' => true, // Newly recruited specialists go to staging
            'has_disc' => false,
            'activation_data' => [],
        ]);

        // Apply immediate benefits
        $this->applySpecialistBenefits($player, $specialist, false);

        // Log the action
        $this->logAction($player, 'recruit_specialist', [
            'specialist_id' => $specialist->id,
            'specialist_name' => $specialist->name,
            'tray_id' => $trayId,
            'tier' => $specialist->tier,
        ]);

        return $playerSpecialist;
    }

    /**
     * Activate a specialist during staging phase
     */
    public function activateSpecialist(GamePlayer $player, PlayerSpecialist $playerSpecialist): void
    {
        if ($this->game->current_phase !== 'staging') {
            throw new GameException('Can only activate specialists during staging phase');
        }

        if ($playerSpecialist->has_disc) {
            throw new GameException('Specialist already has a disc');
        }

        if (! $player->resources->useDiscFromStaging()) {
            throw new GameException('No discs available in staging area');
        }

        // Mark specialist as activated
        $playerSpecialist->activate();

        // Get available actions for this specialist
        $actions = $playerSpecialist->getAvailableActions();

        // Log the activation
        $this->logAction($player, 'activate_specialist', [
            'specialist_id' => $playerSpecialist->specialist_id,
            'specialist_name' => $playerSpecialist->specialist->name,
            'is_senior' => $playerSpecialist->is_senior,
            'available_actions' => $actions,
        ]);
    }

    /**
     * Promote a specialist from Junior to Senior
     */
    public function promoteSpecialist(GamePlayer $player, PlayerSpecialist $playerSpecialist): void
    {
        if ($playerSpecialist->is_senior) {
            throw new GameException('Specialist is already senior');
        }

        // Check promotion requirements
        $requirements = $playerSpecialist->specialist->getPromotionRequirements();
        foreach ($requirements as $attribute => $requiredLevel) {
            if ($player->playerAttributes->{$attribute} < $requiredLevel) {
                throw new GameException("Insufficient {$attribute} to promote specialist");
            }
        }

        // Promote the specialist
        $playerSpecialist->promote();

        // Apply senior benefits
        $this->applySpecialistBenefits($player, $playerSpecialist->specialist, true);

        // Log the promotion
        $this->logAction($player, 'promote_specialist', [
            'specialist_id' => $playerSpecialist->specialist_id,
            'specialist_name' => $playerSpecialist->specialist->name,
        ]);
    }

    /**
     * Perform a travel action
     */
    public function performTravelAction(
        GamePlayer $player,
        int $vesselIndex,
        int $targetBoardId
    ): void {
        // Validate vessel index
        $vessels = $player->resources->getVesselPositions();
        if (! isset($vessels["vessel_{$vesselIndex}"])) {
            throw new GameException('Invalid vessel index');
        }

        // Check if target board exists in game
        $targetBoard = $this->game->oceanBoards()
            ->where('ocean_board_id', $targetBoardId)
            ->firstOrFail();

        // Check travel limitations based on Technology (Ingenuity) level
        $maxDepth = $this->getMaxDepthForIngenuity($player->playerAttributes->ingenuity);
        if ($targetBoard->oceanBoard->depth > $maxDepth) {
            throw new GameException('Vessel cannot reach that depth');
        }

        // Update vessel position
        $player->resources->updateVesselPosition($vesselIndex, [
            'board_id' => $targetBoardId,
            'position' => [$targetBoard->position_x, $targetBoard->position_y],
        ]);

        // Apply arrival bonus
        $this->applyArrivalBonus($player, $targetBoard->oceanBoard);

        // Log the action
        $this->logAction($player, 'travel', [
            'vessel_index' => $vesselIndex,
            'target_board_id' => $targetBoardId,
            'target_board_name' => $targetBoard->oceanBoard->name,
        ]);
    }

    /**
     * Check if a player can take actions
     */
    public function canPlayerTakeAction(GamePlayer $player): bool
    {
        // Check if player has discs in staging
        if ($player->resources->discs_staging > 0) {
            return true;
        }

        // Check if player has unactivated specialists
        $unactivatedSpecialists = $player->specialists()
            ->where('has_disc', false)
            ->where('is_in_staging', true)
            ->count();

        return $unactivatedSpecialists > 0;
    }

    /**
     * Apply specialist benefits to player
     */
    private function applySpecialistBenefits(
        GamePlayer $player,
        Specialist $specialist,
        bool $isSenior
    ): void {
        $benefits = $specialist->getBenefitsFor($isSenior);

        foreach ($benefits as $benefitType => $benefitValue) {
            switch ($benefitType) {
                case 'reputation':
                case 'inspiration':
                case 'coordination':
                case 'ingenuity':
                    $player->playerAttributes->increaseAttribute($benefitType, $benefitValue);
                    break;
                case 'research':
                    $player->playerAttributes->addResearch($benefitValue);
                    break;
                case 'impact_points':
                    $player->playerAttributes->addImpactPoints($benefitValue);
                    break;
            }
        }
    }

    /**
     * Apply arrival bonus from ocean board
     */
    private function applyArrivalBonus(GamePlayer $player, $oceanBoard): void
    {
        $arrivalBonus = $oceanBoard->features['arrival_bonus'] ?? [];

        foreach ($arrivalBonus as $bonusType => $bonusValue) {
            switch ($bonusType) {
                case 'research':
                    $player->playerAttributes->addResearch($bonusValue);
                    break;
                case 'reputation':
                case 'inspiration':
                case 'coordination':
                case 'ingenuity':
                    $player->playerAttributes->increaseAttribute($bonusType, $bonusValue);
                    break;
                case 'impact_points':
                    $player->playerAttributes->addImpactPoints($bonusValue);
                    break;
            }
        }
    }

    /**
     * Get maximum depth based on Ingenuity (Technology) level
     */
    private function getMaxDepthForIngenuity(int $ingenuity): int
    {
        return match (true) {
            $ingenuity >= 10 => 5,
            $ingenuity >= 7 => 4,
            $ingenuity >= 4 => 3,
            $ingenuity >= 2 => 2,
            default => 1,
        };
    }

    /**
     * Log an action
     */
    private function logAction(GamePlayer $player, string $actionType, array $data = []): void
    {
        $player->actions()->create([
            'game_id' => $this->game->id,
            'action_type' => $actionType,
            'round_number' => $this->game->current_round,
            'phase' => $this->game->current_phase,
            'action_data' => $data,
        ]);
    }

    /**
     * Add new activation discs to staging area based on Inspiration level (Phase 1)
     */
    public function addNewDiscs(GamePlayer $player): int
    {
        if ($this->game->current_phase !== 'preparation') {
            throw new GameException('Can only add new discs during preparation phase');
        }

        $discCount = $player->playerAttributes->getDiscCountForInspiration($player->playerAttributes->inspiration);
        $player->resources->addDiscsToStaging($discCount);

        // Log the action
        $this->logAction($player, 'add_new_discs', [
            'inspiration_level' => $player->playerAttributes->inspiration,
            'discs_added' => $discCount,
        ]);

        return $discCount;
    }

    /**
     * Recover discs from activated specialists based on Coordination level (Phase 1)
     */
    public function recoverDiscsFromSpecialists(GamePlayer $player): int
    {
        if ($this->game->current_phase !== 'preparation') {
            throw new GameException('Can only recover discs during preparation phase');
        }

        $maxRecovery = $player->playerAttributes->getMaxDiscRecoveryForCoordination($player->playerAttributes->coordination);

        // Get all activated specialists (those with discs)
        $activatedSpecialists = $player->specialists()
            ->where('has_disc', true)
            ->get();

        $discsToRecover = min($maxRecovery, $activatedSpecialists->count());
        $actualRecovered = 0;
        $specialistsToDeactivate = collect();

        if ($discsToRecover > 0) {
            // Take the first N specialists up to the coordination limit
            $specialistsToDeactivate = $activatedSpecialists->take($discsToRecover);

            foreach ($specialistsToDeactivate as $specialist) {
                // Remove disc from specialist
                $specialist->update(['has_disc' => false]);
                $actualRecovered++;
            }

            // Add recovered discs directly to staging (these discs are coming from specialists, not from board)
            $player->resources->addDiscsToStaging($actualRecovered);
        }

        // Log the action
        $this->logAction($player, 'recover_discs', [
            'coordination_level' => $player->playerAttributes->coordination,
            'max_recoverable' => $maxRecovery,
            'activated_specialists' => $activatedSpecialists->count(),
            'discs_recovered' => $actualRecovered,
            'specialist_ids' => $specialistsToDeactivate->pluck('id')->toArray(),
        ]);

        return $actualRecovered;
    }

    /**
     * Complete Phase 1 preparation for a player and advance game state
     */
    public function completePreparationPhase(GamePlayer $player): array
    {
        if ($this->game->current_phase !== 'preparation') {
            throw new GameException('Can only complete preparation during preparation phase');
        }

        // Verify this is the current player
        $gameEngine = new \App\Services\Game\GameEngine($this->game);
        $currentPlayer = $gameEngine->getCurrentPlayer();
        if ($player->id !== $currentPlayer->id) {
            throw new GameException('Only the current player can complete Phase 1');
        }

        // Check if player has already completed Phase 1
        if ($gameEngine->hasCurrentPlayerCompletedPhase1()) {
            throw new GameException('Player has already completed Phase 1');
        }

        $results = [];

        // Step 1: Add new discs based on inspiration
        $newDiscs = $this->addNewDiscs($player);
        $results['new_discs'] = $newDiscs;

        // Step 2: Recover discs from activated specialists based on coordination
        $recoveredDiscs = $this->recoverDiscsFromSpecialists($player);
        $results['recovered_discs'] = $recoveredDiscs;

        // Step 3: Mark completion and advance game state
        $phaseTransitioned = $gameEngine->completePhase1ForCurrentPlayer();
        $results['phase_transitioned'] = $phaseTransitioned;

        if ($phaseTransitioned) {
            $results['new_phase'] = 'staging';
            $results['message'] = 'All players completed Phase 1. Phase 2 (staging) has begun!';
        } else {
            $nextPlayer = $gameEngine->getCurrentPlayer();
            $results['next_player_id'] = $nextPlayer->user_id;
            $results['message'] = 'Phase 1 complete. Next player\'s turn.';
        }

        // Log completion
        $this->logAction($player, 'complete_preparation_phase', $results);

        return $results;
    }

    /**
     * Begin Phase 2 action by activating a specialist (Step 1)
     */
    public function beginSpecialistAction(GamePlayer $player, int $specialistId): array
    {
        if ($this->game->current_phase !== 'staging') {
            throw new GameException('Can only activate specialists during staging phase');
        }

        // Check if player has discs in staging
        if ($player->resources->discs_staging <= 0) {
            throw new GameException('No activation discs available in staging area');
        }

        // Find the specialist
        $specialist = $player->specialists()
            ->where('id', $specialistId)
            ->where('is_in_staging', true)
            ->first();

        if (! $specialist) {
            throw new GameException('Specialist not found or not available for activation');
        }

        if ($specialist->has_disc) {
            throw new GameException('Specialist is already activated');
        }

        // Check if player has vessels in active positions
        $activeBoards = $player->resources->getOceanBoardsWithVessels();
        if (empty($activeBoards)) {
            throw new GameException('No vessels available to perform actions');
        }

        // Start the action by storing state and activating specialist
        $actionState = [
            'phase' => 'specialist_activation',
            'specialist_id' => $specialistId,
            'specialist_name' => $specialist->specialist->name,
            'available_boards' => $activeBoards,
            'step' => 1,
            'started_at' => now()->toISOString(),
        ];

        // Store action state in player data
        $playerData = $player->player_data ?? [];
        $playerData['current_action'] = $actionState;
        $player->update(['player_data' => $playerData]);

        // Activate the specialist (place disc)
        $player->resources->useDiscFromStaging();
        $specialist->update(['has_disc' => true]);

        // Log the action
        $this->logAction($player, 'begin_specialist_action', [
            'specialist_id' => $specialistId,
            'specialist_name' => $specialist->specialist->name,
            'available_boards' => array_keys($activeBoards),
        ]);

        return [
            'action_state' => $actionState,
            'specialist' => $specialist,
            'available_boards' => $activeBoards,
            'available_actions' => $specialist->getAvailableActions(),
        ];
    }

    /**
     * Execute a specialist action on a chosen ocean board (Step 2)
     */
    public function executeSpecialistAction(
        GamePlayer $player,
        string $actionType,
        string $boardKey,
        array $actionParameters = []
    ): array {
        // Check if player has an action in progress
        $actionState = $this->getCurrentActionState($player);
        if (! $actionState || $actionState['step'] !== 1) {
            throw new GameException('No specialist activation in progress');
        }

        // Get the activated specialist
        $specialist = $player->specialists()->find($actionState['specialist_id']);
        if (! $specialist || ! $specialist->has_disc) {
            throw new GameException('Specialist not found or not activated');
        }

        // Validate the action
        $this->validateSpecialistAction($player, $specialist, $actionType, $boardKey);

        // Get the ocean board
        $gameBoard = $this->getGameOceanBoardFromKey($boardKey);
        if (! $gameBoard) {
            throw new GameException('Ocean board not found');
        }

        // Update action state for step 2
        $actionState['step'] = 2;
        $actionState['action_type'] = $actionType;
        $actionState['board_key'] = $boardKey;
        $actionState['board_name'] = $gameBoard->oceanBoard->name;
        $actionState['action_parameters'] = $actionParameters;

        // Store updated state
        $playerData = $player->player_data ?? [];
        $playerData['current_action'] = $actionState;
        $player->update(['player_data' => $playerData]);

        // Execute the specific action
        $result = $this->performSpecificAction(
            $player,
            $specialist,
            $gameBoard,
            $actionType,
            $actionParameters
        );

        // Complete the action (move to step 3 - completion)
        $actionState['step'] = 3;
        $actionState['completed_at'] = now()->toISOString();
        $actionState['result'] = $result;

        // Store final state
        $playerData['current_action'] = $actionState;
        $player->update(['player_data' => $playerData]);

        // Log the action
        $this->logAction($player, 'execute_specialist_action', [
            'specialist_id' => $specialist->id,
            'specialist_name' => $specialist->specialist->name,
            'action_type' => $actionType,
            'board_key' => $boardKey,
            'board_name' => $gameBoard->oceanBoard->name,
            'result' => $result,
        ]);

        return [
            'action_completed' => true,
            'action_type' => $actionType,
            'board_name' => $gameBoard->oceanBoard->name,
            'result' => $result,
            'action_state' => $actionState,
        ];
    }

    /**
     * Perform the specific action based on type
     */
    private function performSpecificAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        string $actionType,
        array $parameters
    ): array {
        return match ($actionType) {
            'navigate' => $this->performNavigateAction($player, $specialist, $gameBoard, $parameters),
            'dive' => $this->performDiveAction($player, $specialist, $gameBoard, $parameters),
            'research' => $this->performResearchAction($player, $specialist, $gameBoard, $parameters),
            'sonar' => $this->performSonarAction($player, $specialist, $gameBoard, $parameters),
            'conservation' => $this->performConservationAction($player, $specialist, $gameBoard, $parameters),
            default => throw new GameException("Unknown action type: {$actionType}"),
        };
    }

    /**
     * Perform navigation action (Step 3)
     */
    private function performNavigateAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        array $parameters
    ): array {
        $navigationService = new NavigationService($this->game);

        // Get vessel selection from parameters
        $vesselNumber = $parameters['vessel_number'] ?? null;
        $destinationBoard = $parameters['destination_board'] ?? null;

        if (! $vesselNumber) {
            // If no vessel specified, get available vessels for selection
            $availableVessels = $navigationService->getVesselPositions($player);

            return [
                'action' => 'navigate',
                'step' => 'vessel_selection',
                'available_vessels' => $availableVessels,
                'technology_level' => $player->playerAttributes->getTechnologyLevel($player->playerAttributes->ingenuity),
                'message' => 'Select a vessel to move',
            ];
        }

        if (! $destinationBoard) {
            // Get valid destinations for the selected vessel
            $validDestinations = $navigationService->getValidDestinations($player, $vesselNumber);

            if (empty($validDestinations)) {
                throw new GameException('No valid destinations available for this vessel');
            }

            return [
                'action' => 'navigate',
                'step' => 'destination_selection',
                'vessel_number' => $vesselNumber,
                'valid_destinations' => $validDestinations,
                'message' => 'Select destination for vessel',
            ];
        }

        // Execute the movement
        try {
            $movementResult = $navigationService->moveVessel($player, $vesselNumber, $destinationBoard);

            return [
                'action' => 'navigate',
                'step' => 'completed',
                'vessel_moved' => $movementResult,
                'technology_level' => $player->playerAttributes->getTechnologyLevel($player->playerAttributes->ingenuity),
                'message' => "Vessel {$vesselNumber} moved to {$movementResult['board_name']}",
            ];
        } catch (GameException $e) {
            throw new GameException("Navigation failed: {$e->getMessage()}");
        }
    }

    /**
     * Perform dive action (Step 4)
     */
    private function performDiveAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        array $parameters
    ): array {
        // Check if there are available dive tokens
        $availableTokens = $gameBoard->diveTokens()->where('is_used', false)->orderBy('id')->get();

        if ($availableTokens->isEmpty()) {
            throw new GameException('No dive tokens available on this ocean board');
        }

        // Take the top (first) dive token
        $diveToken = $availableTokens->first();

        // Check if this is a token choice action (player choosing between tokens)
        $tokenChoice = $parameters['token_choice'] ?? null;

        if ($tokenChoice !== null) {
            return $this->processDiveTokenChoice($player, $diveToken, $tokenChoice);
        }

        // Check if player already has a stored dive token
        $hasStoredToken = $player->resources->hasStoredDiveToken();
        $storedToken = $hasStoredToken ? $player->resources->getStoredDiveToken() : null;

        if ($hasStoredToken) {
            // Player must choose between new token and stored token
            return [
                'action' => 'dive',
                'step' => 'token_choice',
                'new_token' => [
                    'id' => $diveToken->id,
                    'research_value' => $diveToken->getResearchValue(),
                    'additional_benefits' => $diveToken->getAdditionalBenefits(),
                    'image_path' => $diveToken->diveToken->image_path,
                ],
                'stored_token' => [
                    'id' => $storedToken->id,
                    'research_value' => $storedToken->getResearchValue(),
                    'additional_benefits' => $storedToken->getAdditionalBenefits(),
                    'image_path' => $storedToken->diveToken->image_path,
                ],
                'message' => 'Choose which dive token to use (the other will be discarded)',
            ];
        } else {
            // Player can choose to use immediately or store
            return [
                'action' => 'dive',
                'step' => 'use_or_store',
                'dive_token' => [
                    'id' => $diveToken->id,
                    'research_value' => $diveToken->getResearchValue(),
                    'additional_benefits' => $diveToken->getAdditionalBenefits(),
                    'image_path' => $diveToken->diveToken->image_path,
                ],
                'message' => 'Use dive token immediately or store for later?',
            ];
        }
    }

    /**
     * Process the player's choice for dive token usage
     */
    private function processDiveTokenChoice(GamePlayer $player, \App\Models\GameDiveToken $newToken, string $choice): array
    {
        $storedToken = $player->resources->getStoredDiveToken();

        switch ($choice) {
            case 'use_new':
                // Use the new token, discard stored token if exists
                if ($storedToken) {
                    $storedToken->use($player, 'discarded');
                    $player->resources->clearStoredDiveToken();
                }

                return $this->useDiveToken($player, $newToken);

            case 'use_stored':
                // Use the stored token, discard new token
                if (! $storedToken) {
                    throw new GameException('No stored token available');
                }
                $newToken->use($player, 'discarded');
                $player->resources->clearStoredDiveToken();

                return $this->useDiveToken($player, $storedToken);

            case 'store_new':
                // Store the new token (no stored token exists)
                $newToken->use($player, 'stored');
                $player->resources->storeDiveToken($newToken);

                return [
                    'action' => 'dive',
                    'step' => 'completed',
                    'token_stored' => true,
                    'dive_token' => [
                        'id' => $newToken->id,
                        'research_value' => $newToken->getResearchValue(),
                        'image_path' => $newToken->diveToken->image_path,
                    ],
                    'message' => 'Dive token stored for later use',
                ];

            case 'use_immediately':
                // Use the new token immediately (no stored token exists)
                return $this->useDiveToken($player, $newToken);

            default:
                throw new GameException('Invalid token choice');
        }
    }

    /**
     * Use a dive token and apply its benefits
     */
    private function useDiveToken(GamePlayer $player, \App\Models\GameDiveToken $diveToken): array
    {
        // Mark token as used
        $diveToken->use($player, 'research');

        // Apply research points
        $researchGained = $diveToken->getResearchValue();
        $player->playerAttributes->addResearch($researchGained);

        // TODO: Apply additional benefits when we implement choice system
        $additionalBenefits = $diveToken->getAdditionalBenefits();

        return [
            'action' => 'dive',
            'step' => 'completed',
            'token_used' => true,
            'research_gained' => $researchGained,
            'additional_benefits' => $additionalBenefits,
            'dive_token' => [
                'id' => $diveToken->id,
                'research_value' => $researchGained,
                'image_path' => $diveToken->diveToken->image_path,
            ],
            'message' => "Gained {$researchGained} research points from dive token",
        ];
    }

    /**
     * Perform research action (Steps 5-8)
     */
    private function performResearchAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        array $parameters
    ): array {
        // Check if board has available journal sites
        $availableJournalSites = $this->getAvailableJournalSites($gameBoard);
        if (empty($availableJournalSites)) {
            throw new GameException('No available journal sites on this ocean board');
        }

        // If no journal selected yet, present available journals
        $selectedJournal = $parameters['journal_id'] ?? null;
        if (! $selectedJournal) {
            $matchingJournals = $this->getMatchingJournals($availableJournalSites);

            return [
                'action' => 'research',
                'step' => 'journal_selection',
                'available_journals' => $matchingJournals,
                'available_sites' => $availableJournalSites,
                'message' => 'Select a journal to publish',
            ];
        }

        // Validate journal selection
        $journal = $this->game->availableJournals()->where('id', $selectedJournal)->first();
        if (! $journal) {
            throw new GameException('Journal not available');
        }

        // Check if player can afford the journal
        if ($player->playerAttributes->research < $journal->research_cost) {
            throw new GameException("Insufficient research. Need {$journal->research_cost}, have {$player->playerAttributes->research}");
        }

        // Get selected journal site
        $siteIndex = $parameters['site_index'] ?? 0;
        if (! isset($availableJournalSites[$siteIndex])) {
            throw new GameException('Invalid journal site selected');
        }

        // Pay research cost
        $player->playerAttributes->spendResearch($journal->research_cost);

        // Place disc on journal site
        $player->discs()->create([
            'ocean_board_id' => $gameBoard->ocean_board_id,
            'feature_type' => 'journal',
            'feature_index' => $siteIndex,
            'placement_round' => $this->game->current_round,
        ]);

        // Remove disc from board discs available
        $player->resources->removeDiscFromBoard();

        // Publish the journal
        $publishedJournal = $player->publishedJournals()->create([
            'journal_id' => $journal->id,
            'published_round' => $this->game->current_round,
            'additional_benefits_claimed' => [],
        ]);

        // Remove journal from available pool
        $this->game->removeJournalFromAvailable($journal->id);

        // Apply immediate benefits
        $immediateRewards = $this->applyJournalBenefits($player, $journal);

        // Check for completed links
        $completedLinks = $this->checkForCompletedLinks($gameBoard, 'journal', $siteIndex);
        $linkRewards = $this->processCompletedLinks($completedLinks);

        return [
            'action' => 'research',
            'step' => 'completed',
            'journal_published' => [
                'id' => $journal->id,
                'title' => $journal->title,
                'research_cost' => $journal->research_cost,
            ],
            'research_spent' => $journal->research_cost,
            'remaining_research' => $player->playerAttributes->research,
            'immediate_rewards' => $immediateRewards,
            'completed_links' => $completedLinks,
            'link_rewards' => $linkRewards,
            'disc_placed' => ['ocean_board' => $gameBoard->oceanBoard->name, 'site_index' => $siteIndex],
            'message' => "Published journal '{$journal->title}' for {$journal->research_cost} research",
        ];
    }

    /**
     * Perform sonar action (Steps 5-8)
     */
    private function performSonarAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        array $parameters
    ): array {
        // Check if board has available sonar tracks
        $availableSonarTracks = $this->getAvailableSonarTracks($gameBoard);
        if (empty($availableSonarTracks)) {
            throw new GameException('No available sonar tracks on this ocean board');
        }

        // If multiple tracks available, let player choose
        $selectedTrack = $parameters['track_index'] ?? null;
        if ($selectedTrack === null && count($availableSonarTracks) > 1) {
            return [
                'action' => 'sonar',
                'step' => 'track_selection',
                'available_tracks' => $availableSonarTracks,
                'message' => 'Select which sonar track to use',
            ];
        }

        // Use first available track if only one option
        $trackIndex = $selectedTrack ?? array_key_first($availableSonarTracks);
        $sonarTrack = $availableSonarTracks[$trackIndex];

        // Find leftmost empty space on the track
        $leftmostSpace = $this->getLeftmostEmptySpace($gameBoard, $trackIndex);
        if ($leftmostSpace === null) {
            throw new GameException('No empty spaces available on selected sonar track');
        }

        // Place disc on sonar track
        $player->discs()->create([
            'ocean_board_id' => $gameBoard->ocean_board_id,
            'feature_type' => 'sonar',
            'feature_index' => $trackIndex,
            'placement_round' => $this->game->current_round,
        ]);

        // Remove disc from board discs available
        $player->resources->removeDiscFromBoard();

        // Get immediate rewards from this space
        $immediateRewards = $this->getSonarSpaceRewards($sonarTrack, $leftmostSpace);
        $this->applyImmediateRewards($player, $immediateRewards);

        // Check for discovery opportunity
        $discoveryInfo = $this->getSonarDiscoveryInfo($sonarTrack, $leftmostSpace);
        $discoveryResult = null;

        if ($discoveryInfo) {
            // Handle discovery if depth stack specified
            $selectedDepth = $parameters['discovery_depth'] ?? null;
            $selectedBoard = $parameters['discovery_board'] ?? null;

            if (! $selectedDepth && $discoveryInfo['depth_options']) {
                return [
                    'action' => 'sonar',
                    'step' => 'discovery_depth_selection',
                    'track_index' => $trackIndex,
                    'space_index' => $leftmostSpace,
                    'immediate_rewards' => $immediateRewards,
                    'discovery_options' => $discoveryInfo['depth_options'],
                    'message' => 'Select depth for zone discovery',
                ];
            }

            if ($selectedDepth && ! $selectedBoard) {
                $availableBoards = $this->getAvailableBoardsForDepth($selectedDepth);
                if (count($availableBoards) > 1) {
                    return [
                        'action' => 'sonar',
                        'step' => 'discovery_board_selection',
                        'track_index' => $trackIndex,
                        'space_index' => $leftmostSpace,
                        'immediate_rewards' => $immediateRewards,
                        'depth' => $selectedDepth,
                        'available_boards' => $availableBoards,
                        'message' => "Select ocean board from depth {$selectedDepth}",
                    ];
                }
                $selectedBoard = $availableBoards[0]['id'] ?? null;
            }

            if ($selectedDepth && $selectedBoard) {
                $discoveryResult = $this->performZoneDiscovery($selectedDepth, $selectedBoard);
            }
        }

        // Check for completed links
        $completedLinks = $this->checkForCompletedLinks($gameBoard, 'sonar', $trackIndex);
        $linkRewards = $this->processCompletedLinks($completedLinks);

        return [
            'action' => 'sonar',
            'step' => 'completed',
            'track_used' => $trackIndex,
            'space_occupied' => $leftmostSpace,
            'immediate_rewards' => $immediateRewards,
            'discovery_result' => $discoveryResult,
            'completed_links' => $completedLinks,
            'link_rewards' => $linkRewards,
            'disc_placed' => ['ocean_board' => $gameBoard->oceanBoard->name, 'track' => $trackIndex, 'space' => $leftmostSpace],
            'message' => "Sonar scan completed on track {$trackIndex}, space {$leftmostSpace}",
        ];
    }

    /**
     * Perform conservation action (Steps 5-8)
     */
    private function performConservationAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        GameOceanBoard $gameBoard,
        array $parameters
    ): array {
        // Check if board has available conservation sites
        $availableConservationSites = $this->getAvailableConservationSites($gameBoard);
        if (empty($availableConservationSites)) {
            throw new GameException('No available conservation sites on this ocean board');
        }

        // If multiple sites available, let player choose
        $selectedSite = $parameters['site_index'] ?? null;
        if ($selectedSite === null && count($availableConservationSites) > 1) {
            return [
                'action' => 'conservation',
                'step' => 'site_selection',
                'available_sites' => $availableConservationSites,
                'message' => 'Select which conservation site to use',
            ];
        }

        // Use first available site if only one option
        $siteIndex = $selectedSite ?? array_key_first($availableConservationSites);
        $conservationSite = $availableConservationSites[$siteIndex];

        // Check research cost and payment method
        $baseCost = $conservationSite['research_cost'] ?? 1;
        $costReduction = $parameters['cost_reduction'] ?? 0; // From dive tokens
        $finalCost = max(0, $baseCost - $costReduction);

        $paymentMethod = $parameters['payment_method'] ?? 'research';
        $useDiveToken = $parameters['use_dive_token'] ?? false;

        if ($paymentMethod === 'research') {
            // Pay with research from track
            if ($player->playerAttributes->research < $finalCost) {
                throw new GameException("Insufficient research. Need {$finalCost}, have {$player->playerAttributes->research}");
            }
            $player->playerAttributes->spendResearch($finalCost);
            $paymentInfo = ['method' => 'research', 'amount' => $finalCost];
        } elseif ($paymentMethod === 'dive_token') {
            // Pay with dive token
            $diveToken = $player->resources->getStoredDiveToken();
            if (! $diveToken || $diveToken->getResearchValue() < $finalCost) {
                throw new GameException('Insufficient dive token value or no dive token available');
            }
            $diveToken->use($player, 'conservation');
            $player->resources->clearStoredDiveToken();
            $paymentInfo = ['method' => 'dive_token', 'token_id' => $diveToken->id, 'value_used' => $finalCost];
        } else {
            throw new GameException('Invalid payment method');
        }

        // Place disc on conservation site
        $player->discs()->create([
            'ocean_board_id' => $gameBoard->ocean_board_id,
            'feature_type' => 'conservation',
            'feature_index' => $siteIndex,
            'placement_round' => $this->game->current_round,
        ]);

        // Remove disc from board discs available
        $player->resources->removeDiscFromBoard();

        // Get immediate rewards from conservation site
        $immediateRewards = $conservationSite['rewards'] ?? [];
        $this->applyImmediateRewards($player, $immediateRewards);

        // Apply impact points (conservation actions commonly provide impact)
        $impactGained = $immediateRewards['impact'] ?? 1;
        $player->playerAttributes->addImpactPoints($impactGained);

        // Check for completed links
        $completedLinks = $this->checkForCompletedLinks($gameBoard, 'conservation', $siteIndex);
        $linkRewards = $this->processCompletedLinks($completedLinks);

        return [
            'action' => 'conservation',
            'step' => 'completed',
            'site_used' => $siteIndex,
            'research_cost' => $baseCost,
            'final_cost' => $finalCost,
            'cost_reduction' => $costReduction,
            'payment_info' => $paymentInfo,
            'remaining_research' => $player->playerAttributes->research,
            'immediate_rewards' => $immediateRewards,
            'impact_gained' => $impactGained,
            'completed_links' => $completedLinks,
            'link_rewards' => $linkRewards,
            'disc_placed' => ['ocean_board' => $gameBoard->oceanBoard->name, 'site_index' => $siteIndex],
            'message' => "Conservation action completed at site {$siteIndex} for {$finalCost} research",
        ];
    }

    /**
     * Complete the current action and clean up state
     */
    public function completeCurrentAction(GamePlayer $player): array
    {
        $actionState = $this->getCurrentActionState($player);
        if (! $actionState) {
            throw new GameException('No action in progress');
        }

        if ($actionState['step'] !== 3) {
            throw new GameException('Action not ready for completion');
        }

        // Clear the action state
        $playerData = $player->player_data ?? [];
        unset($playerData['current_action']);
        $player->update(['player_data' => $playerData]);

        // Log completion
        $this->logAction($player, 'complete_action', [
            'action_type' => $actionState['action_type'],
            'board_name' => $actionState['board_name'],
            'duration_seconds' => now()->diffInSeconds($actionState['started_at']),
        ]);

        return [
            'action_completed' => true,
            'action_type' => $actionState['action_type'],
            'result' => $actionState['result'],
        ];
    }

    /**
     * Get available actions for a player at current state
     */
    public function getAvailableActionsForPlayer(GamePlayer $player): array
    {
        $availableActions = [];

        // Check if player has action in progress
        $actionState = $this->getCurrentActionState($player);
        if ($actionState) {
            return [
                'has_action_in_progress' => true,
                'current_step' => $actionState['step'],
                'action_state' => $actionState,
                'can_cancel' => true,
            ];
        }

        // Check if player can start new actions
        if ($this->game->current_phase !== 'staging') {
            return ['phase_error' => 'Actions only available during staging phase'];
        }

        // Check if player has discs
        if ($player->resources->discs_staging <= 0) {
            return ['disc_error' => 'No activation discs available'];
        }

        // Get available specialists
        $availableSpecialists = $player->specialists()
            ->where('is_in_staging', true)
            ->where('has_disc', false)
            ->with('specialist')
            ->get();

        // Get active vessels and boards
        $activeBoards = $player->resources->getOceanBoardsWithVessels();

        $availableActions = [
            'can_start_action' => count($availableSpecialists) > 0 && count($activeBoards) > 0,
            'available_specialists' => $availableSpecialists->map(function ($spec) {
                return [
                    'id' => $spec->id,
                    'name' => $spec->specialist->name,
                    'is_senior' => $spec->is_senior,
                    'available_actions' => $spec->getAvailableActions(),
                ];
            }),
            'available_boards' => $activeBoards,
            'staging_discs' => $player->resources->discs_staging,
        ];

        return $availableActions;
    }

    /**
     * Cancel current action and reset state (Step 10 - Undo/Reset)
     */
    public function cancelCurrentAction(GamePlayer $player): bool
    {
        $playerData = $player->player_data ?? [];
        $actionState = $playerData['current_action'] ?? null;

        if (! $actionState) {
            return false; // No action to cancel
        }

        // Restore disc to staging if specialist was activated
        if (isset($actionState['specialist_id'])) {
            $specialist = $player->specialists()->find($actionState['specialist_id']);
            if ($specialist && $specialist->has_disc) {
                $specialist->update(['has_disc' => false]);
                $player->resources->returnDiscsToStaging(1);
            }
        }

        // Remove any discs placed on ocean boards during this action
        if (isset($actionState['board_discs_placed'])) {
            foreach ($actionState['board_discs_placed'] as $discPlacement) {
                // TODO: Remove discs from ocean boards when we implement that
            }
        }

        // Clear action state
        unset($playerData['current_action']);
        $player->update(['player_data' => $playerData]);

        // Log the cancellation
        $this->logAction($player, 'cancel_action', [
            'cancelled_action' => $actionState,
        ]);

        return true;
    }

    /**
     * Get current action state for a player
     */
    public function getCurrentActionState(GamePlayer $player): ?array
    {
        $playerData = $player->player_data ?? [];

        return $playerData['current_action'] ?? null;
    }

    /**
     * Check if player has an action in progress
     */
    public function hasActionInProgress(GamePlayer $player): bool
    {
        return $this->getCurrentActionState($player) !== null;
    }

    /**
     * Validate that a specialist can perform an action on a given ocean board
     */
    public function validateSpecialistAction(
        GamePlayer $player,
        PlayerSpecialist $specialist,
        string $actionType,
        string $boardKey
    ): bool {
        // Check if player has vessel on this board
        $activeBoards = $player->resources->getOceanBoardsWithVessels();
        if (! array_key_exists($boardKey, $activeBoards)) {
            throw new GameException('No vessel available on this ocean board');
        }

        // Check if specialist can perform this action
        $availableActions = $specialist->getAvailableActions();
        if (! in_array($actionType, $availableActions)) {
            throw new GameException('Specialist cannot perform this action');
        }

        // Find the actual game ocean board
        $gameBoard = $this->getGameOceanBoardFromKey($boardKey);
        if (! $gameBoard) {
            throw new GameException('Ocean board not found');
        }

        // Validate action is possible on this board
        return $this->validateActionOnBoard($actionType, $gameBoard);
    }

    /**
     * Get game ocean board from board key
     */
    private function getGameOceanBoardFromKey(string $boardKey): ?GameOceanBoard
    {
        // Convert board key to board name
        $boardName = match ($boardKey) {
            'sea_star' => 'The Sea Star',
            'volcanic_island' => 'Volcanic Island',
            'looking_glass' => 'The Looking Glass',
            default => ucwords(str_replace('_', ' ', $boardKey)),
        };

        return $this->game->oceanBoards()
            ->whereHas('oceanBoard', function ($query) use ($boardName) {
                $query->where('name', $boardName);
            })
            ->first();
    }

    /**
     * Validate that an action can be performed on a specific ocean board
     */
    private function validateActionOnBoard(string $actionType, GameOceanBoard $gameBoard): bool
    {
        $oceanBoard = $gameBoard->oceanBoard;

        return match ($actionType) {
            'navigate' => true, // Navigation is always possible
            'dive' => $oceanBoard->getDiveSites() > 0 && $gameBoard->hasAvailableDiveTokens(),
            'research' => ($oceanBoard->features['research_sites'] ?? 0) > 0,
            'sonar' => ($oceanBoard->features['sonar_tracks'] ?? 0) > 0,
            'conservation' => ($oceanBoard->features['conservation_sites'] ?? 0) > 0,
            default => false,
        };
    }

    /**
     * Get available journal sites on ocean board
     */
    private function getAvailableJournalSites(GameOceanBoard $gameBoard): array
    {
        $features = $gameBoard->oceanBoard->features ?? [];
        $journalSites = [];

        foreach ($features as $index => $feature) {
            if ($feature['type'] === 'journal_site') {
                // Check if site is already occupied
                $isOccupied = $gameBoard->game->discs()
                    ->where('ocean_board_id', $gameBoard->ocean_board_id)
                    ->where('feature_type', 'journal')
                    ->where('feature_index', $index)
                    ->exists();

                if (! $isOccupied) {
                    $journalSites[$index] = $feature;
                }
            }
        }

        return $journalSites;
    }

    /**
     * Get matching journals for available sites
     */
    private function getMatchingJournals(array $availableJournalSites): array
    {
        $availableJournals = $this->game->availableJournals;
        $matchingJournals = [];

        foreach ($availableJournals as $journal) {
            $journalFieldSymbols = $journal->field_symbols ?? [];

            foreach ($availableJournalSites as $siteIndex => $site) {
                $siteFieldSymbols = $site['field_symbols'] ?? [];

                // Check if any journal field symbol matches any site field symbol
                if (array_intersect($journalFieldSymbols, $siteFieldSymbols)) {
                    $matchingJournals[] = [
                        'id' => $journal->id,
                        'title' => $journal->title,
                        'research_cost' => $journal->research_cost,
                        'field_symbols' => $journalFieldSymbols,
                        'site_index' => $siteIndex,
                    ];
                    break; // Found a match, no need to check other sites for this journal
                }
            }
        }

        return $matchingJournals;
    }

    /**
     * Apply journal benefits to player
     */
    private function applyJournalBenefits(GamePlayer $player, $journal): array
    {
        $immediateRewards = $journal->immediate_rewards ?? [];

        foreach ($immediateRewards as $rewardType => $rewardValue) {
            switch ($rewardType) {
                case 'reputation':
                case 'inspiration':
                case 'coordination':
                case 'ingenuity':
                    $player->playerAttributes->increaseAttribute($rewardType, $rewardValue);
                    break;
                case 'research':
                    $player->playerAttributes->addResearch($rewardValue);
                    break;
                case 'impact_points':
                    $player->playerAttributes->addImpactPoints($rewardValue);
                    break;
                case 'promotion':
                    // Handle promotion trigger
                    $immediateRewards['promotion_triggered'] = true;
                    break;
            }
        }

        return $immediateRewards;
    }

    /**
     * Get available sonar tracks on ocean board
     */
    private function getAvailableSonarTracks(GameOceanBoard $gameBoard): array
    {
        $features = $gameBoard->oceanBoard->features ?? [];
        $sonarTracks = [];

        foreach ($features as $index => $feature) {
            if ($feature['type'] === 'sonar_track') {
                // Check if track has any empty spaces
                $occupiedSpaces = $gameBoard->game->discs()
                    ->where('ocean_board_id', $gameBoard->ocean_board_id)
                    ->where('feature_type', 'sonar')
                    ->where('feature_index', $index)
                    ->count();

                $totalSpaces = count($feature['coordinates'] ?? []);
                if ($occupiedSpaces < $totalSpaces) {
                    $sonarTracks[$index] = $feature;
                }
            }
        }

        return $sonarTracks;
    }

    /**
     * Get leftmost empty space on sonar track
     */
    private function getLeftmostEmptySpace(GameOceanBoard $gameBoard, int $trackIndex): ?int
    {
        $occupiedSpaces = $gameBoard->game->discs()
            ->where('ocean_board_id', $gameBoard->ocean_board_id)
            ->where('feature_type', 'sonar')
            ->where('feature_index', $trackIndex)
            ->pluck('space_index')
            ->toArray();

        $features = $gameBoard->oceanBoard->features ?? [];
        $track = $features[$trackIndex] ?? null;
        if (! $track || $track['type'] !== 'sonar_track') {
            return null;
        }

        $totalSpaces = count($track['coordinates'] ?? []);
        for ($i = 0; $i < $totalSpaces; $i++) {
            if (! in_array($i, $occupiedSpaces)) {
                return $i; // Return leftmost empty space
            }
        }

        return null; // Track is full
    }

    /**
     * Get immediate rewards from sonar track space
     */
    private function getSonarSpaceRewards(array $sonarTrack, int $spaceIndex): array
    {
        $rewards = $sonarTrack['rewards'][$spaceIndex] ?? [];

        return $rewards;
    }

    /**
     * Get discovery information from sonar track space
     */
    private function getSonarDiscoveryInfo(array $sonarTrack, int $spaceIndex): ?array
    {
        $discovery = $sonarTrack['discovery'][$spaceIndex] ?? null;
        if (! $discovery) {
            return null;
        }

        return [
            'depth_options' => $discovery['depth_range'] ?? [],
            'board_selection' => $discovery['board_selection'] ?? 'choose',
        ];
    }

    /**
     * Get available boards for depth
     */
    private function getAvailableBoardsForDepth(int $depth): array
    {
        // This would interface with the zone stacks
        // For now, return placeholder data
        return [
            ['id' => "depth-{$depth}-board-1", 'name' => "Ocean Board from Depth {$depth}"],
            ['id' => "depth-{$depth}-board-2", 'name' => "Ocean Board from Depth {$depth} Alt"],
        ];
    }

    /**
     * Perform zone discovery
     */
    private function performZoneDiscovery(int $depth, string $boardId): array
    {
        // This would handle the actual zone discovery mechanics
        // For now, return placeholder data
        return [
            'depth' => $depth,
            'board_id' => $boardId,
            'board_name' => 'New Ocean Zone',
            'discovery_bonus' => ['research' => 2, 'reputation' => 1],
        ];
    }

    /**
     * Get available conservation sites on ocean board
     */
    private function getAvailableConservationSites(GameOceanBoard $gameBoard): array
    {
        $features = $gameBoard->oceanBoard->features ?? [];
        $conservationSites = [];

        foreach ($features as $index => $feature) {
            if ($feature['type'] === 'conservation_site') {
                // Check if site is already occupied
                $isOccupied = $gameBoard->game->discs()
                    ->where('ocean_board_id', $gameBoard->ocean_board_id)
                    ->where('feature_type', 'conservation')
                    ->where('feature_index', $index)
                    ->exists();

                if (! $isOccupied) {
                    $conservationSites[$index] = $feature;
                }
            }
        }

        return $conservationSites;
    }

    /**
     * Apply immediate rewards to player
     */
    private function applyImmediateRewards(GamePlayer $player, array $rewards): void
    {
        foreach ($rewards as $rewardType => $rewardValue) {
            switch ($rewardType) {
                case 'reputation':
                case 'inspiration':
                case 'coordination':
                case 'ingenuity':
                    $player->playerAttributes->increaseAttribute($rewardType, $rewardValue);
                    break;
                case 'research':
                    $player->playerAttributes->addResearch($rewardValue);
                    break;
                case 'impact_points':
                    $player->playerAttributes->addImpactPoints($rewardValue);
                    break;
            }
        }
    }

    /**
     * Check for completed links on ocean board
     */
    private function checkForCompletedLinks(GameOceanBoard $gameBoard, string $featureType, int $featureIndex): array
    {
        $links = $gameBoard->oceanBoard->features['links'] ?? [];
        $completedLinks = [];

        foreach ($links as $linkIndex => $link) {
            // Check if this action placement completes a link
            $action1 = $link['action1'] ?? null;
            $action2 = $link['action2'] ?? null;

            if (! $action1 || ! $action2) {
                continue;
            }

            // Check if either endpoint of the link matches our placed disc
            $matchesAction1 = $action1['feature_type'] === $featureType && $action1['feature_position'] === $featureIndex;
            $matchesAction2 = $action2['feature_type'] === $featureType && $action2['feature_position'] === $featureIndex;

            if ($matchesAction1 || $matchesAction2) {
                // Check if both endpoints are now occupied
                $endpoint1Occupied = $this->isLinkEndpointOccupied($gameBoard, $action1);
                $endpoint2Occupied = $this->isLinkEndpointOccupied($gameBoard, $action2);

                if ($endpoint1Occupied && $endpoint2Occupied) {
                    $completedLinks[] = [
                        'link_index' => $linkIndex,
                        'bonus' => $link['bonus'] ?? [],
                        'action1' => $action1,
                        'action2' => $action2,
                    ];
                }
            }
        }

        return $completedLinks;
    }

    /**
     * Check if link endpoint is occupied
     */
    private function isLinkEndpointOccupied(GameOceanBoard $gameBoard, array $action): bool
    {
        return $gameBoard->game->discs()
            ->where('ocean_board_id', $gameBoard->ocean_board_id)
            ->where('feature_type', $action['feature_type'])
            ->where('feature_index', $action['feature_position'])
            ->exists();
    }

    /**
     * Process completed links and return rewards
     */
    private function processCompletedLinks(array $completedLinks): array
    {
        $linkRewards = [];

        foreach ($completedLinks as $link) {
            $bonus = $link['bonus'] ?? [];
            $linkRewards[] = [
                'link_index' => $link['link_index'],
                'rewards' => $bonus,
            ];

            // TODO: Apply link rewards to all players with discs on the link endpoints
            // This would involve finding all players with discs on both endpoints
            // and applying the bonus rewards to each player
        }

        return $linkRewards;
    }
}
