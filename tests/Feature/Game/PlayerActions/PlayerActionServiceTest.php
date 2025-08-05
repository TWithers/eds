<?php

use App\Enums\Action;
use App\Game\PlayerActions\PlayerActionService;
use App\Game\PlayerActions\ActionValidator;
use App\Game\PlayerActions\AvailableAction;
use App\Models\DefaultOceanBoard;
use App\States\Factories\GameStateFactory;
use App\States\Factories\PlayerStateFactory;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Facades\Verbs;

beforeEach(function () {
    $this->gameState = GameStateFactory::new(\App\States\GameState::class)->create();
    $this->playerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
        'game_id' => $this->gameState->id,
    ]);
    
    $this->service = new PlayerActionService();
});

describe('PlayerActionService Basic Functionality', function () {
    it('returns empty array when player state not found', function () {
        $actions = $this->service->getAvailableActions('non-existent-id');
        expect($actions)->toBeEmpty();
    });

    it('returns empty array when game state not found', function () {
        $orphanPlayerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => 'non-existent-game-id',
        ]);
        
        $actions = $this->service->getAvailableActions($orphanPlayerState->id);
        expect($actions)->toBeEmpty();
    });

    it('returns available actions when player has discs and specialists', function () {
        $playerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 3,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel', 'dive'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
                [
                    'ocean_board_id' => null,
                    'launched' => false,
                ],
            ],
        ]);

        $actions = $this->service->getAvailableActions($playerState->id);
        expect($actions)->toBeArray();
    });
});

describe('Specialist-based Actions', function () {
    beforeEach(function () {
        $this->playerStateWithSpecialists = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 3,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel', 'dive'],
                ],
                [
                    'id' => 'specialist-2',
                    'specialist_id' => 2,
                    'is_activated' => true,
                    'actions' => ['sonar', 'conserve'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
            ],
        ]);
    });

    it('filters actions by specific specialist', function () {
        $actions = $this->service->getActionsForSpecialist(
            $this->playerStateWithSpecialists->id,
            'specialist-1'
        );

        expect($actions)->toBeArray();
        
        foreach ($actions as $action) {
            expect($action)->toBeInstanceOf(AvailableAction::class);
            expect($action->getSpecialistId())->toBe('specialist-1');
        }
    });

    it('returns empty array for activated specialist', function () {
        $actions = $this->service->getActionsForSpecialist(
            $this->playerStateWithSpecialists->id,
            'specialist-2'
        );

        expect($actions)->toBeEmpty();
    });

    it('returns empty array for non-existent specialist', function () {
        $actions = $this->service->getActionsForSpecialist(
            $this->playerStateWithSpecialists->id,
            'non-existent-specialist'
        );

        expect($actions)->toBeEmpty();
    });
});

describe('Ocean Board Actions', function () {
    beforeEach(function () {
        $this->playerStateWithVessels = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 3,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel', 'dive', 'sonar', 'conserve'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
                [
                    'ocean_board_id' => 2,
                    'launched' => true,
                ],
                [
                    'ocean_board_id' => null,
                    'launched' => false,
                ],
            ],
        ]);
    });

    it('returns actions for specific ocean board where vessel is deployed', function () {
        $actions = $this->service->getActionsForBoard(
            $this->playerStateWithVessels->id,
            1
        );

        expect($actions)->toBeArray();
        
        foreach ($actions as $action) {
            expect($action)->toBeInstanceOf(AvailableAction::class);
            expect($action->oceanBoardId)->toBe(1);
            expect($action->isOnBoard())->toBeTrue();
        }
    });

    it('returns empty array for board without deployed vessel', function () {
        $actions = $this->service->getActionsForBoard(
            $this->playerStateWithVessels->id,
            99
        );

        expect($actions)->toBeEmpty();
    });

    it('returns empty array for board without vessel', function () {
        $actions = $this->service->getActionsForBoard(
            $this->playerStateWithVessels->id,
            99  // Board without vessel
        );

        expect($actions)->toBeEmpty();
    });
});

describe('Journal Actions', function () {
    beforeEach(function () {
        $this->playerStateWithJournals = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 3,
            'journals' => [
                [
                    'id' => 'journal-1',
                    'journal_id' => 1,
                    'used_spaces' => 1,
                    'total_spaces' => 4,
                    'available_actions' => [
                        [
                            'type' => 'double_dive',
                            'costs' => [],
                        ],
                        [
                            'type' => 'travel_extra',
                            'costs' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'journal-2',
                    'journal_id' => 2,
                    'used_spaces' => 4,
                    'total_spaces' => 4,
                    'available_actions' => [
                        [
                            'type' => 'promote',
                            'costs' => [],
                        ],
                    ],
                ],
            ],
        ]);
    });

    it('returns available journal actions', function () {
        $actions = $this->service->getActionsForJournal(
            $this->playerStateWithJournals->id,
            'journal-1'
        );

        expect($actions)->toBeArray();
        expect($actions)->toHaveCount(2);
        
        foreach ($actions as $action) {
            expect($action)->toBeInstanceOf(AvailableAction::class);
            expect($action->isJournalAction())->toBeTrue();
            expect($action->getDiscCost())->toBe(2);
        }
    });

    it('returns empty array for full journal', function () {
        $actions = $this->service->getActionsForJournal(
            $this->playerStateWithJournals->id,
            'journal-2'
        );

        expect($actions)->toBeEmpty();
    });

    it('returns empty array for non-existent journal', function () {
        $actions = $this->service->getActionsForJournal(
            $this->playerStateWithJournals->id,
            'non-existent-journal'
        );

        expect($actions)->toBeEmpty();
    });
});

describe('Specialist Lookup for Ocean Board Actions', function () {
    beforeEach(function () {
        $this->playerStateWithMultipleSpecialists = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 3,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel'],
                ],
                [
                    'id' => 'specialist-2',
                    'specialist_id' => 2,
                    'is_activated' => false,
                    'actions' => ['dive'],
                ],
                [
                    'id' => 'specialist-3',
                    'specialist_id' => 3,
                    'is_activated' => true,
                    'actions' => ['travel', 'dive'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
            ],
        ]);
    });

    it('returns specialists who can perform action on specific board feature', function () {
        $specialists = $this->service->getSpecialistsForAction(
            $this->playerStateWithMultipleSpecialists->id,
            1,
            1
        );

        expect($specialists)->toBeArray();
        
        foreach ($specialists as $specialist) {
            expect($specialist)->toHaveKey('id');
            expect($specialist)->toHaveKey('is_activated');
            expect($specialist['is_activated'])->toBeFalse();
        }
    });

    it('returns empty array for board without vessel', function () {
        $specialists = $this->service->getSpecialistsForAction(
            $this->playerStateWithMultipleSpecialists->id,
            99,
            1
        );

        expect($specialists)->toBeEmpty();
    });

    it('returns empty array for non-existent feature', function () {
        $specialists = $this->service->getSpecialistsForAction(
            $this->playerStateWithMultipleSpecialists->id,
            1,
            999
        );

        expect($specialists)->toBeEmpty();
    });
});

describe('Disc Requirements', function () {
    it('correctly calculates disc costs for different action types', function () {
        $playerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 2,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel', 'dive', 'sonar', 'conserve'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
            ],
        ]);

        $actions = $this->service->getAvailableActions($playerState->id);
        
        $travelActions = collect($actions)->filter(fn($action) => $action->action === Action::Travel);
        $diveActions = collect($actions)->filter(fn($action) => $action->action === Action::Dive);
        
        foreach ($travelActions as $action) {
            expect($action->getDiscCost())->toBe(1);
        }
        
        foreach ($diveActions as $action) {
            expect($action->getDiscCost())->toBe(1);
        }
    });

    it('filters out actions when insufficient discs', function () {
        $playerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
            'game_id' => $this->gameState->id,
            'staging_discs' => 0,
            'specialists' => [
                [
                    'id' => 'specialist-1',
                    'specialist_id' => 1,
                    'is_activated' => false,
                    'actions' => ['travel', 'dive'],
                ],
            ],
            'vessels' => [
                [
                    'ocean_board_id' => 1,
                    'launched' => true,
                ],
            ],
        ]);

        $actions = $this->service->getAvailableActions($playerState->id);
        expect($actions)->toBeEmpty();
    });
});