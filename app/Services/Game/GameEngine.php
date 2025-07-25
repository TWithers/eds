<?php

namespace App\Services\Game;

use App\Models\Game;
use App\Models\GameOceanBoard;
use App\Models\GamePlayer;
use App\Models\OceanBoard;
use App\Models\Scenario;
use App\Models\Specialist;
use App\Models\User;
use App\Services\Game\Exceptions\GameException;
use Illuminate\Support\Collection;

class GameEngine
{
    public function __construct(
        private Game $game
    ) {}

    /**
     * Get the game instance
     */
    public function getGame(): Game
    {
        return $this->game;
    }

    /**
     * Create a new game with initial setup
     */
    public static function createGame(
        string $name,
        int $scenario = 1,
        bool $isSolo = false
    ): Game {
        $game = Game::create([
            'name' => $name,
            'scenario' => $scenario,
            'current_players' => 0,
            'status' => 'setup',
            'current_round' => 1,
            'current_phase' => 'preparation',
            'game_data' => [],
        ]);

        $gameEngine = new self($game);
        $gameEngine->initializeScenario();

        return $game;
    }

    /**
     * Add a player to the game
     */
    public function addPlayer(User $user, string $color): GamePlayer
    {
        if ($this->game->status !== 'setup') {
            throw new GameException('Cannot add players to a game that has already started');
        }

        if ($this->game->current_players >= 4) {
            throw new GameException('Game is full');
        }

        // Check if color is already taken
        if ($this->game->players()->where('player_color', $color)->exists()) {
            throw new GameException("Color {$color} is already taken");
        }

        $turnOrder = $this->game->current_players + 1;

        $gamePlayer = $this->game->players()->create([
            'user_id' => $user->id,
            'player_color' => $color,
            'turn_order' => $turnOrder,
            'is_active' => true,
            'player_data' => [],
        ]);

        // Initialize player attributes with starting values
        $gamePlayer->playerAttributes()->create([
            'reputation' => 0, // Players start with 0 reputation (tier 1 access)
            'inspiration' => 1,
            'coordination' => 1,
            'ingenuity' => 1,
            'research' => 0,
            'impact_points' => 0,
        ]);

        // Initialize player resources
        $gamePlayer->resources()->create([
            'discs_staging' => 0,
            'discs_board' => 0,
            'dive_token_id' => null,
            'vessels_data' => $this->getStartingVesselPositions(),
        ]);

        // Assign team leader based on player color
        $this->assignTeamLeader($gamePlayer, $color);

        $this->game->increment('current_players');

        // Set current player to first player if this is the first player
        if ($turnOrder === 1) {
            $this->game->update(['current_player_id' => $user->id]);
        }

        return $gamePlayer;
    }

    /**
     * Start the game
     */
    public function startGame(): void
    {
        if ($this->game->status !== 'setup') {
            throw new GameException('Game has already started');
        }

        if ($this->game->current_players < 1) {
            throw new GameException('Need at least 1 player to start');
        }

        $this->game->update(['status' => 'playing']);

        // Apply arrival bonuses for all players starting at The Sea Star
        $this->applyStartingArrivalBonuses();

        $this->logGameEvent('game_started', [
            'players' => $this->game->current_players,
            'scenario' => $this->game->scenario,
        ]);
    }

    /**
     * Start a new round
     */
    public function startRound(): void
    {
        if (! $this->game->isActive()) {
            throw new GameException('Game is not active');
        }

        // Handle setback cards for rounds 2-6 (and 7 for solo)
        if ($this->game->current_round > 1) {
            $this->handleSetbackCard();
        }

        $this->game->update(['current_phase' => 'preparation']);

        $this->logGameEvent('round_started', [
            'round' => $this->game->current_round,
        ]);
    }

    /**
     * Start preparation phase
     */
    public function startPreparationPhase(): void
    {
        $this->game->update(['current_phase' => 'preparation']);

        // Reset Phase 1 completion tracking for all players
        $this->resetPhase1CompletionStatus();

        // Set current player to first player for Phase 1
        $firstPlayer = $this->game->players()->orderBy('turn_order')->first();
        $this->game->update(['current_player_id' => $firstPlayer->user_id]);

        $this->logGameEvent('preparation_phase_started', [
            'round' => $this->game->current_round,
            'current_player_id' => $firstPlayer->user_id,
        ]);
    }

    /**
     * Start staging phase
     */
    public function startStagingPhase(): void
    {
        $this->game->update(['current_phase' => 'staging']);

        $this->logGameEvent('staging_phase_started', [
            'round' => $this->game->current_round,
        ]);
    }

    /**
     * Get current player
     */
    public function getCurrentPlayer(): GamePlayer
    {
        return $this->game->players()
            ->where('user_id', $this->game->current_player_id)
            ->firstOrFail();
    }

    /**
     * Advance to next player in turn order
     */
    public function advanceToNextPlayer(): void
    {
        $currentPlayer = $this->getCurrentPlayer();
        $nextPlayer = $this->game->players()
            ->where('turn_order', '>', $currentPlayer->turn_order)
            ->orderBy('turn_order')
            ->first();

        if (! $nextPlayer) {
            // Wrap around to first player
            $nextPlayer = $this->game->players()
                ->orderBy('turn_order')
                ->first();
        }

        $this->game->update(['current_player_id' => $nextPlayer->user_id]);
    }

    /**
     * End current round and advance to next
     */
    public function endRound(): void
    {
        $maxRounds = $this->game->current_players === 1 ? 7 : 6; // Solo mode has 7 rounds

        if ($this->game->current_round >= $maxRounds) {
            $this->endGame();

            return;
        }

        $this->game->increment('current_round');

        // Wave marker advances to next player
        $this->advanceWaveMarker();

        $this->startRound();
    }

    /**
     * End the game
     */
    public function endGame(): void
    {
        $this->game->update(['status' => 'completed']);

        // Calculate final scores
        $scores = $this->calculateFinalScores();

        $this->logGameEvent('game_ended', [
            'final_scores' => $scores,
        ]);
    }

    /**
     * Initialize scenario-specific setup
     */
    private function initializeScenario(): void
    {
        // For Mission 1, create the initial ocean boards
        $this->setupMission1Boards();

        // Initialize specialist tray
        $this->initializeSpecialistTray();

        // Setup journal system
        $this->game->setupJournals();
    }

    /**
     * Setup Mission 1 specific boards
     */
    private function setupMission1Boards(): void
    {
        // Create the four starting boards for Mission 1
        $seaStar = OceanBoard::factory()->seaStar()->create();
        $volcanicIsland = OceanBoard::factory()->volcanicIsland()->create();
        $lookingGlass = OceanBoard::factory()->lookingGlass()->create();

        // Create a random Zone 1 board
        $randomZone1 = OceanBoard::factory()->create(['depth' => 1]);

        // Place boards using the placement system (no discovery bonuses during setup)
        $this->placeOceanBoard($seaStar, 2, 0); // Column C, Depth 1
        $this->placeOceanBoard($volcanicIsland, 1, 0); // Column B, Depth 1
        $this->placeOceanBoard($randomZone1, 3, 0); // Column D, Depth 1
        $this->placeOceanBoard($lookingGlass, 2, 1); // Column C, Depth 2
    }

    /**
     * Get starting vessel positions (only vessel 1 active initially)
     */
    private function getStartingVesselPositions(): array
    {
        return [
            'vessel_1' => ['board' => 'sea_star', 'position' => [2, 0], 'active' => true],
            'vessel_2' => ['board' => 'sea_star', 'position' => [2, 0], 'active' => false],
            'vessel_3' => ['board' => 'sea_star', 'position' => [2, 0], 'active' => false],
        ];
    }

    /**
     * Apply arrival bonuses for starting at The Sea Star
     */
    private function applyStartingArrivalBonuses(): void
    {
        foreach ($this->game->players as $player) {
            // Sea Star gives 1 research as arrival bonus
            $player->playerAttributes->addResearch(1);
        }
    }

    /**
     * Handle setback cards
     */
    private function handleSetbackCard(): void
    {
        // TODO: Implement setback card logic
        $this->logGameEvent('setback_card_drawn', [
            'round' => $this->game->current_round,
        ]);
    }

    /**
     * Advance wave marker to next player
     */
    private function advanceWaveMarker(): void
    {
        $currentPlayer = $this->getCurrentPlayer();
        $nextPlayer = $this->game->players()
            ->where('turn_order', '>', $currentPlayer->turn_order)
            ->orderBy('turn_order')
            ->first();

        if (! $nextPlayer) {
            // Wrap around to first player
            $nextPlayer = $this->game->players()
                ->orderBy('turn_order')
                ->first();
        }

        $this->game->update(['current_player_id' => $nextPlayer->user_id]);
    }

    /**
     * Initialize specialist tray for the game
     */
    private function initializeSpecialistTray(): void
    {
        // Get all non-team-leader specialists
        $specialists = Specialist::where('is_team_leader', false)->get();

        // Group specialists by tier
        $specialistsByTier = $specialists->groupBy('tier');

        // For tiers 1-4, add 3 specialists of each type
        for ($tier = 1; $tier <= 4; $tier++) {
            $tierSpecialists = $specialistsByTier[$tier] ?? collect();
            $position = 0;

            foreach ($tierSpecialists as $specialist) {
                // Add 3 copies of each specialist type
                for ($copy = 0; $copy < 3; $copy++) {
                    $this->game->specialistTray()->create([
                        'tier' => $tier,
                        'position' => $position,
                        'specialist_id' => $specialist->id,
                        'is_available' => true,
                    ]);
                    $position++;
                }
            }
        }

        // For tier 5, shuffle and place 9 unique specialists
        $tier5Specialists = $specialistsByTier[5] ?? collect();
        $shuffledTier5 = $tier5Specialists->shuffle()->take(9);

        foreach ($shuffledTier5 as $index => $specialist) {
            $this->game->specialistTray()->create([
                'tier' => 5,
                'position' => $index,
                'specialist_id' => $specialist->id,
                'is_available' => true,
            ]);
        }
    }

    /**
     * Assign team leader to player based on color
     */
    private function assignTeamLeader(GamePlayer $gamePlayer, string $color): void
    {
        // Find the team leader for this color
        $teamLeaderName = ucfirst($color).' Team Leader';
        $teamLeader = Specialist::where('name', $teamLeaderName)
            ->where('is_team_leader', true)
            ->first();

        if ($teamLeader) {
            // Create player specialist - disc will be removed in phase 1 of round 1
            $gamePlayer->specialists()->create([
                'specialist_id' => $teamLeader->id,
                'is_senior' => true, // Team leaders start as senior
                'is_in_staging' => true,
                'has_disc' => false, // Disc gets removed in preparation phase of round 1
                'activation_data' => ['round' => 1, 'phase' => 'setup'],
            ]);
        }
    }

    /**
     * Get available specialists for recruitment by tier
     */
    public function getAvailableSpecialists(int $tier): array
    {
        return $this->game->specialistTray()
            ->where('tier', $tier)
            ->where('is_available', true)
            ->with('specialist')
            ->get()
            ->toArray();
    }

    /**
     * Get available specialists for a specific player based on their reputation
     */
    public function getAvailableSpecialistsForPlayer(GamePlayer $player): array
    {
        $maxTier = $player->playerAttributes->getMaxTierForReputation($player->playerAttributes->reputation);
        $availableSpecialists = [];

        for ($tier = 1; $tier <= $maxTier; $tier++) {
            $specialists = $this->getAvailableSpecialists($tier);
            if (! empty($specialists)) {
                $availableSpecialists[$tier] = $specialists;
            }
        }

        return $availableSpecialists;
    }

    /**
     * Complete Phase 1 for current player and advance game state
     */
    public function completePhase1ForCurrentPlayer(): bool
    {
        if ($this->game->current_phase !== 'preparation') {
            throw new GameException('Not in preparation phase');
        }

        $currentPlayer = $this->getCurrentPlayer();

        // Mark current player as having completed Phase 1
        $this->markPlayerPhase1Complete($currentPlayer);

        // Check if all players have completed Phase 1
        if ($this->allPlayersCompletedPhase1()) {
            // All players done - start Phase 2 (staging)
            $this->startStagingPhase();

            return true; // Phase transition occurred
        } else {
            // Move to next player for Phase 1
            $this->advanceToNextPlayerForPhase1();

            return false; // Still in Phase 1
        }
    }

    /**
     * Mark a player as having completed Phase 1
     */
    private function markPlayerPhase1Complete(GamePlayer $player): void
    {
        $playerData = $player->player_data ?? [];
        $playerData['phase1_complete'] = true;
        $playerData['phase1_completed_at'] = now()->toISOString();

        $player->update(['player_data' => $playerData]);

        $this->logGameEvent('player_completed_phase1', [
            'player_id' => $player->id,
            'user_id' => $player->user_id,
            'round' => $this->game->current_round,
        ]);
    }

    /**
     * Check if all players have completed Phase 1
     */
    private function allPlayersCompletedPhase1(): bool
    {
        $completedCount = $this->game->players()
            ->get()
            ->filter(function ($player) {
                return $player->player_data['phase1_complete'] ?? false;
            })
            ->count();

        return $completedCount === $this->game->current_players;
    }

    /**
     * Advance to next player for Phase 1 completion
     */
    private function advanceToNextPlayerForPhase1(): void
    {
        $currentPlayer = $this->getCurrentPlayer();

        // Find next player who hasn't completed Phase 1
        $nextPlayer = $this->game->players()
            ->where('turn_order', '>', $currentPlayer->turn_order)
            ->get()
            ->first(function ($player) {
                return ! ($player->player_data['phase1_complete'] ?? false);
            });

        // If no player found after current, wrap around to beginning
        if (! $nextPlayer) {
            $nextPlayer = $this->game->players()
                ->orderBy('turn_order')
                ->get()
                ->first(function ($player) {
                    return ! ($player->player_data['phase1_complete'] ?? false);
                });
        }

        if ($nextPlayer) {
            $this->game->update(['current_player_id' => $nextPlayer->user_id]);

            $this->logGameEvent('phase1_player_changed', [
                'previous_player_id' => $currentPlayer->user_id,
                'current_player_id' => $nextPlayer->user_id,
                'round' => $this->game->current_round,
            ]);
        }
    }

    /**
     * Reset Phase 1 completion status for all players
     */
    private function resetPhase1CompletionStatus(): void
    {
        foreach ($this->game->players()->get() as $player) {
            $playerData = $player->player_data ?? [];
            $playerData['phase1_complete'] = false;
            $player->update(['player_data' => $playerData]);
        }
    }

    /**
     * Get players who still need to complete Phase 1
     */
    public function getPlayersAwaitingPhase1(): Collection
    {
        return $this->game->players()
            ->get()
            ->filter(function ($player) {
                return ! ($player->player_data['phase1_complete'] ?? false);
            });
    }

    /**
     * Check if current player has completed Phase 1
     */
    public function hasCurrentPlayerCompletedPhase1(): bool
    {
        $currentPlayer = $this->getCurrentPlayer();

        return $currentPlayer->player_data['phase1_complete'] ?? false;
    }

    /**
     * Calculate final scores for all players
     */
    private function calculateFinalScores(): array
    {
        $scores = [];

        foreach ($this->game->players as $player) {
            $scores[$player->id] = $player->getTotalScore();
        }

        return $scores;
    }

    /**
     * Place an ocean board on the game map with dive tokens and optional discovery bonuses
     */
    public function placeOceanBoard(
        OceanBoard $oceanBoard,
        int $positionX,
        int $positionY,
        ?GamePlayer $discoverer = null
    ): GameOceanBoard {
        // Create the game ocean board
        $gameBoard = $this->game->oceanBoards()->create([
            'ocean_board_id' => $oceanBoard->id,
            'position_x' => $positionX,
            'position_y' => $positionY,
            'board_state' => [],
        ]);

        // Add dive tokens if the board has dive sites
        $diveSites = $oceanBoard->getDiveSites();
        if ($diveSites > 0) {
            $this->placeDiveTokensOnBoard($gameBoard, $diveSites);
        }

        // Apply discovery bonuses if there's a discoverer
        if ($discoverer) {
            $this->applyDiscoveryBonuses($discoverer, $oceanBoard);
        }

        $this->logGameEvent('ocean_board_placed', [
            'ocean_board_id' => $oceanBoard->id,
            'ocean_board_name' => $oceanBoard->name,
            'position_x' => $positionX,
            'position_y' => $positionY,
            'dive_sites' => $diveSites,
            'discoverer_id' => $discoverer?->id,
        ]);

        return $gameBoard;
    }

    /**
     * Place dive tokens on an ocean board
     */
    private function placeDiveTokensOnBoard(GameOceanBoard $gameBoard, int $diveSiteCount): void
    {
        // Get shuffled dive tokens for this game
        $availableTokens = $this->getShuffledDiveTokens();

        // Take the required number of tokens
        $tokensToPlace = $availableTokens->take($diveSiteCount);

        $tokensToPlace->values()->each(function ($diveToken, $index) use ($gameBoard) {
            $this->game->diveTokens()->create([
                'dive_token_id' => $diveToken->id,
                'ocean_board_id' => $gameBoard->id,
                'dive_site_index' => $index,
                'is_used' => false,
                'used_by_player_id' => null,
                'used_as' => null,
            ]);
        });

        // Advance the dive token index
        $this->advanceDiveTokenIndex($diveSiteCount);
    }

    /**
     * Get shuffled dive tokens for placement (maintains game state)
     */
    private function getShuffledDiveTokens()
    {
        // Get or create shuffled dive token order for this game
        $gameData = $this->game->game_data ?? [];

        if (! isset($gameData['dive_token_order'])) {
            // Create shuffled order of all 36 dive tokens
            $allTokens = \App\Models\DiveToken::all();
            $shuffledOrder = [];

            // Expand tokens based on their count (e.g., if count=3, add 3 instances)
            foreach ($allTokens as $token) {
                for ($i = 0; $i < $token->count; $i++) {
                    $shuffledOrder[] = $token->id;
                }
            }

            // Shuffle the order
            shuffle($shuffledOrder);

            // Store in game data
            $gameData['dive_token_order'] = $shuffledOrder;
            $gameData['next_dive_token_index'] = 0;
            $this->game->update(['game_data' => $gameData]);
        }

        // Get remaining tokens from the shuffled order
        $currentIndex = $gameData['next_dive_token_index'] ?? 0;
        $remainingTokenIds = array_slice($gameData['dive_token_order'], $currentIndex);

        // Update the index for next time
        $gameData['next_dive_token_index'] = $currentIndex;
        $this->game->update(['game_data' => $gameData]);

        // Return the actual token models
        return \App\Models\DiveToken::whereIn('id', $remainingTokenIds)
            ->get()
            ->sortBy(fn ($token) => array_search($token->id, $remainingTokenIds));
    }

    /**
     * Advance dive token index after placing tokens
     */
    private function advanceDiveTokenIndex(int $count): void
    {
        $gameData = $this->game->game_data ?? [];
        $currentIndex = $gameData['next_dive_token_index'] ?? 0;
        $gameData['next_dive_token_index'] = $currentIndex + $count;
        $this->game->update(['game_data' => $gameData]);
    }

    /**
     * Apply discovery bonuses to the player who discovered the board
     */
    private function applyDiscoveryBonuses(GamePlayer $player, OceanBoard $oceanBoard): void
    {
        $discoveryBonuses = $oceanBoard->features['discovery_bonus'] ?? [];

        foreach ($discoveryBonuses as $bonusType => $bonusValue) {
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

        $this->logGameEvent('discovery_bonus_applied', [
            'player_id' => $player->id,
            'ocean_board_id' => $oceanBoard->id,
            'bonuses' => $discoveryBonuses,
        ]);
    }

    /**
     * Log a game event
     */
    private function logGameEvent(string $eventType, array $data = []): void
    {
        $this->game->events()->create([
            'event_type' => $eventType,
            'event_data' => $data,
        ]);
    }
}
