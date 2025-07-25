<?php

use App\Models\Game;
use App\Models\GameOceanBoard;
use App\Models\GamePlayer;
use App\Models\Journal;
use App\Models\OceanBoard;
use App\Models\PlayerAttribute;
use App\Models\PlayerResource;
use App\Models\User;
use App\Services\Game\ActionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ActionHandler Phase 2 Actions', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->game = Game::factory()->create([
            'current_phase' => 'staging',
            'current_round' => 1,
        ]);

        $this->gamePlayer = GamePlayer::factory()->create([
            'game_id' => $this->game->id,
            'user_id' => $this->user->id,
        ]);

        // Create player attributes and resources
        $this->playerAttributes = PlayerAttribute::create([
            'game_player_id' => $this->gamePlayer->id,
            'reputation' => 1,
            'inspiration' => 1,
            'coordination' => 1,
            'ingenuity' => 1,
            'research' => 0,
            'impact_points' => 0,
        ]);

        $this->playerResources = PlayerResource::create([
            'game_player_id' => $this->gamePlayer->id,
            'discs_staging' => 5,
            'discs_board' => 0,
            'vessels_data' => [],
        ]);

        $this->actionHandler = new ActionHandler($this->game);

        // Set up game data with journals
        $this->game->setupJournals();

        // Helper function to create game board with features
        $this->createGameBoardWithFeatures = function (array $features): GameOceanBoard {
            $oceanBoard = OceanBoard::create([
                'name' => 'Test Ocean Board',
                'board_type' => 'standard',
                'depth' => 1,
                'image_path' => '/test.jpg',
                'features' => $features,
            ]);

            return GameOceanBoard::create([
                'game_id' => $this->game->id,
                'ocean_board_id' => $oceanBoard->id,
                'position_x' => 0,
                'position_y' => 0,
                'board_state' => [],
            ]);
        };
    });

    describe('Research/Journal Action', function () {
        it('throws exception when no journal sites available', function () {
            // Create ocean board with no journal sites
            $gameBoard = (($this->createGameBoardWithFeatures))([]);

            $this->actionHandler->performResearchAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );
        })->throws('No available journal sites on this ocean board');

        it('returns journal selection step when no journal specified', function () {
            // Create ocean board with journal sites
            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'journal_site',
                    'field_symbols' => ['brown_x', 'blue_circle'],
                ],
            ]);

            // Create matching journals
            $journal = Journal::factory()->create([
                'field_symbols' => ['brown_x'],
                'research_cost' => 2,
            ]);

            $result = $this->actionHandler->performResearchAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );

            expect($result['action'])->toBe('research');
            expect($result['step'])->toBe('journal_selection');
            expect($result['available_journals'])->toBeArray();
        });

        it('successfully publishes journal with sufficient research', function () {
            // Set up player with sufficient research
            $this->playerAttributes->update(['research' => 5]);

            // Create ocean board with journal sites
            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'journal_site',
                    'field_symbols' => ['brown_x'],
                ],
            ]);

            // Create journal
            $journal = Journal::factory()->create([
                'field_symbols' => ['brown_x'],
                'research_cost' => 3,
                'immediate_rewards' => ['reputation' => 2],
            ]);

            // Add journal to available pool
            $gameData = $this->game->game_data ?? [];
            $gameData['available_journals'] = [$journal->id];
            $this->game->update(['game_data' => $gameData]);

            $result = $this->actionHandler->performResearchAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                ['journal_id' => $journal->id, 'site_index' => 0]
            );

            expect($result['action'])->toBe('research');
            expect($result['step'])->toBe('completed');
            expect($result['journal_published']['id'])->toBe($journal->id);
            expect($result['research_spent'])->toBe(3);

            // Verify player's research was spent
            expect($this->gamePlayer->fresh()->playerAttributes->research)->toBe(2);

            // Verify journal was published
            expect($this->gamePlayer->publishedJournals()->count())->toBe(1);

            // Verify disc was placed
            expect($this->gamePlayer->discs()->count())->toBe(1);
        });

        it('throws exception when insufficient research', function () {
            // Set up player with insufficient research
            $this->playerAttributes->update(['research' => 1]);

            $gameBoard = ($this->createGameBoardWithFeatures)([
                ['type' => 'journal_site', 'field_symbols' => ['brown_x']],
            ]);

            $journal = Journal::factory()->create([
                'field_symbols' => ['brown_x'],
                'research_cost' => 3,
            ]);

            $gameData = $this->game->game_data ?? [];
            $gameData['available_journals'] = [$journal->id];
            $this->game->update(['game_data' => $gameData]);

            $this->actionHandler->performResearchAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                ['journal_id' => $journal->id]
            );
        })->throws('Insufficient research');
    });

    describe('Sonar Action', function () {
        it('throws exception when no sonar tracks available', function () {
            $gameBoard = ($this->createGameBoardWithFeatures)([]);

            $this->actionHandler->performSonarAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );
        })->throws('No available sonar tracks on this ocean board');

        it('returns track selection when multiple tracks available', function () {
            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'sonar_track',
                    'coordinates' => [['x' => 100, 'y' => 100], ['x' => 200, 'y' => 100]],
                ],
                [
                    'type' => 'sonar_track',
                    'coordinates' => [['x' => 100, 'y' => 200], ['x' => 200, 'y' => 200]],
                ],
            ]);

            $result = $this->actionHandler->performSonarAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );

            expect($result['action'])->toBe('sonar');
            expect($result['step'])->toBe('track_selection');
            expect(count($result['available_tracks']))->toBe(2);
        });

        it('successfully completes sonar action on single track', function () {
            // Give player a disc to place
            $this->playerResources->update(['discs_board' => 1]);

            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'sonar_track',
                    'coordinates' => [['x' => 100, 'y' => 100], ['x' => 200, 'y' => 100]],
                    'rewards' => [['reputation' => 1], ['research' => 2]],
                ],
            ]);

            $result = $this->actionHandler->performSonarAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );

            expect($result['action'])->toBe('sonar');
            expect($result['step'])->toBe('completed');
            expect($result['track_used'])->toBe(0);
            expect($result['space_occupied'])->toBe(0);

            // Verify disc was placed
            expect($this->gamePlayer->discs()->count())->toBe(1);
            expect($this->gamePlayer->discs()->first()->feature_type)->toBe('sonar');
        });
    });

    describe('Conservation Action', function () {
        it('throws exception when no conservation sites available', function () {
            $gameBoard = ($this->createGameBoardWithFeatures)([]);

            $this->actionHandler->performConservationAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );
        })->throws('No available conservation sites on this ocean board');

        it('returns site selection when multiple sites available', function () {
            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'conservation_site',
                    'research_cost' => 2,
                    'rewards' => ['impact' => 1],
                ],
                [
                    'type' => 'conservation_site',
                    'research_cost' => 3,
                    'rewards' => ['impact' => 2],
                ],
            ]);

            $result = $this->actionHandler->performConservationAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                []
            );

            expect($result['action'])->toBe('conservation');
            expect($result['step'])->toBe('site_selection');
            expect(count($result['available_sites']))->toBe(2);
        });

        it('successfully completes conservation action with research payment', function () {
            // Set up player with sufficient research
            $this->playerAttributes->update(['research' => 5]);
            $this->playerResources->update(['discs_board' => 1]);

            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'conservation_site',
                    'research_cost' => 2,
                    'rewards' => ['impact' => 1],
                ],
            ]);

            $result = $this->actionHandler->performConservationAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                ['payment_method' => 'research']
            );

            expect($result['action'])->toBe('conservation');
            expect($result['step'])->toBe('completed');
            expect($result['final_cost'])->toBe(2);
            expect($result['payment_info']['method'])->toBe('research');

            // Verify research was spent
            expect($this->gamePlayer->fresh()->playerAttributes->research)->toBe(3);

            // Verify impact was gained
            expect($this->gamePlayer->fresh()->playerAttributes->impact_points)->toBe(1);

            // Verify disc was placed
            expect($this->gamePlayer->discs()->count())->toBe(1);
            expect($this->gamePlayer->discs()->first()->feature_type)->toBe('conservation');
        });

        it('throws exception when insufficient research', function () {
            $this->playerAttributes->update(['research' => 1]);

            $gameBoard = ($this->createGameBoardWithFeatures)([
                [
                    'type' => 'conservation_site',
                    'research_cost' => 3,
                ],
            ]);

            $this->actionHandler->performConservationAction(
                $this->gamePlayer,
                null,
                $gameBoard,
                ['payment_method' => 'research']
            );
        })->throws('Insufficient research');
    });
});
