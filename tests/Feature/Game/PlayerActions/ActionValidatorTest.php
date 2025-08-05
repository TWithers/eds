<?php

use App\Enums\Action;
use App\Game\PlayerActions\ActionValidator;
use App\Game\PlayerActions\ActionRequirement;
use App\States\Factories\PlayerStateFactory;
use App\States\PlayerState;

beforeEach(function () {
    $this->validator = new ActionValidator();
    $this->playerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create([
        'staging_discs' => 3,
        'research' => 5,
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
            [
                'ocean_board_id' => 2,
                'launched' => true,
            ],
            [
                'ocean_board_id' => null,
                'launched' => false,
            ],
        ],
        'journals' => [
            [
                'id' => 'journal-1',
                'used_spaces' => 1,
                'total_spaces' => 4,
            ],
            [
                'id' => 'journal-2',
                'used_spaces' => 4,
                'total_spaces' => 4,
            ],
        ],
    ]);
});

describe('Disc Validation', function () {
    it('validates sufficient discs for requirement', function () {
        $requirement = new ActionRequirement(Action::Travel, 2);
        
        expect($this->validator->hasRequiredDiscs($this->playerState, $requirement))->toBeTrue();
    });

    it('rejects insufficient discs for requirement', function () {
        $requirement = new ActionRequirement(Action::Travel, 5);
        
        expect($this->validator->hasRequiredDiscs($this->playerState, $requirement))->toBeFalse();
    });

    it('gets correct disc count', function () {
        expect($this->validator->getDiscCount($this->playerState))->toBe(3);
    });

    it('handles empty disc array', function () {
        $emptyPlayerState = PlayerStateFactory::new(\App\States\PlayerState::class)->create(['staging_discs' => 0]);
        
        expect($this->validator->getDiscCount($emptyPlayerState))->toBe(0);
    });
});

describe('Research Validation', function () {
    it('validates sufficient research for cost', function () {
        expect($this->validator->canAffordResearchCost($this->playerState, 3))->toBeTrue();
    });

    it('rejects insufficient research for cost', function () {
        expect($this->validator->canAffordResearchCost($this->playerState, 10))->toBeFalse();
    });

    it('allows null research cost', function () {
        expect($this->validator->canAffordResearchCost($this->playerState, null))->toBeTrue();
    });

    it('gets correct research count', function () {
        expect($this->validator->getResearchCount($this->playerState))->toBe(5);
    });
});

describe('Specialist Validation', function () {
    it('validates available specialist can perform action', function () {
        $specialist = $this->playerState->specialists[0];
        
        expect($this->validator->canSpecialistPerformAction($specialist, Action::Travel, $this->playerState))->toBeTrue();
    });

    it('rejects activated specialist', function () {
        $specialist = $this->playerState->specialists[1];
        
        expect($this->validator->canSpecialistPerformAction($specialist, Action::Sonar, $this->playerState))->toBeFalse();
    });

    it('rejects specialist without required action', function () {
        $specialist = $this->playerState->specialists[0];
        
        expect($this->validator->canSpecialistPerformAction($specialist, Action::Sonar, $this->playerState))->toBeFalse();
    });

    it('identifies available specialists', function () {
        expect($this->validator->isSpecialistAvailable($this->playerState->specialists[0]))->toBeTrue();
        expect($this->validator->isSpecialistAvailable($this->playerState->specialists[1]))->toBeFalse();
    });

    it('finds specialists with specific action', function () {
        expect($this->validator->hasSpecialistWithAction($this->playerState, Action::Travel))->toBeTrue();
        expect($this->validator->hasSpecialistWithAction($this->playerState, Action::Sonar))->toBeFalse();
    });

    it('gets all available specialists for action', function () {
        $specialists = $this->validator->getAvailableSpecialistsForAction($this->playerState, Action::Travel);
        
        expect($specialists)->toHaveCount(1);
        expect($specialists[0]['id'])->toBe('specialist-1');
    });

    it('gets all available specialists', function () {
        $specialists = $this->validator->getAvailableSpecialists($this->playerState);
        
        expect($specialists)->toHaveCount(1);
        expect($specialists[0]['is_activated'])->toBeFalse();
    });
});

describe('Vessel Validation', function () {
    it('validates vessel deployed on board', function () {
        expect($this->validator->hasVesselOnBoard($this->playerState, 1))->toBeTrue();
        expect($this->validator->hasVesselOnBoard($this->playerState, 2))->toBeTrue();
    });

    it('rejects vessel not on board', function () {
        expect($this->validator->hasVesselOnBoard($this->playerState, 99))->toBeFalse();
    });

    it('gets launched vessels', function () {
        $vessels = $this->validator->getLaunchedVessels($this->playerState);
        
        expect($vessels)->toHaveCount(2);
        expect($vessels[0]['ocean_board_id'])->toBe(1);
        expect($vessels[1]['ocean_board_id'])->toBe(2);
        
        foreach ($vessels as $vessel) {
            expect($vessel['launched'])->toBeTrue();
            expect($vessel)->toHaveKey('index');
        }
    });
});

describe('Journal Validation', function () {
    it('validates journal with available spaces', function () {
        $journal = $this->playerState->journals[0];
        
        expect($this->validator->hasAvailableJournalSpaces($journal))->toBeTrue();
    });

    it('rejects full journal', function () {
        $journal = $this->playerState->journals[1];
        
        expect($this->validator->hasAvailableJournalSpaces($journal))->toBeFalse();
    });

    it('handles journal without space data', function () {
        $emptyJournal = ['id' => 'test'];
        
        expect($this->validator->hasAvailableJournalSpaces($emptyJournal))->toBeTrue();
    });
});

describe('Full Action Requirement Validation', function () {
    it('validates complete valid requirement', function () {
        $requirement = new ActionRequirement(
            action: Action::Travel,
            requiredDiscs: 2,
            researchCost: 3,
            specialistRequirements: [
                'id' => 'specialist-1',
                'is_activated' => false,
                'has_action' => true,
            ]
        );

        $result = $this->validator->validateActionRequirement($this->playerState, $requirement);
        
        expect($result['valid'])->toBeTrue();
        expect($result['errors'])->toBeEmpty();
    });

    it('identifies multiple validation errors', function () {
        $requirement = new ActionRequirement(
            action: Action::Sonar,
            requiredDiscs: 5,
            researchCost: 10,
            specialistRequirements: [
                'id' => 'specialist-2',
                'is_activated' => false,
                'has_action' => true,
            ]
        );

        $result = $this->validator->validateActionRequirement($this->playerState, $requirement);
        
        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toContain('Insufficient discs available');
        expect($result['errors'])->toContain('Insufficient research to afford this action');
        expect($result['errors'])->toContain('Required specialist is not available');
    });

    it('validates requirement without specialist', function () {
        $requirement = new ActionRequirement(
            action: Action::Journal,
            requiredDiscs: 2,
            researchCost: null,
            specialistRequirements: []
        );

        $result = $this->validator->validateActionRequirement($this->playerState, $requirement);
        
        expect($result['valid'])->toBeTrue();
        expect($result['errors'])->toBeEmpty();
    });

    it('identifies missing specialist', function () {
        $requirement = new ActionRequirement(
            action: Action::Travel,
            requiredDiscs: 1,
            researchCost: null,
            specialistRequirements: [
                'id' => 'non-existent-specialist',
                'is_activated' => false,
                'has_action' => true,
            ]
        );

        $result = $this->validator->validateActionRequirement($this->playerState, $requirement);
        
        expect($result['valid'])->toBeFalse();
        expect($result['errors'])->toContain('Required specialist not found');
    });
});