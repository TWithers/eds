<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\PlayerJoined;
use App\Models\User;
use App\States\PlayerState;
use App\Enums\PlayerTurnPhases;
use App\Enums\Reward;

describe('PlayerState', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->gameEvent = GameCreated::fire();
        
        $this->playerEvent = PlayerJoined::fire(
            game_id: $this->gameEvent->game_id,
            user_id: $this->user->id,
            player_color: 'purple'
        );
        
        $this->playerState = PlayerState::load($this->playerEvent->player_id);
    });

    test('it initializes with default values', function () {
        expect($this->playerState->player_turn_phase)->toBe(PlayerTurnPhases::Recruitment)
            ->and($this->playerState->reputation)->toBe(0)
            ->and($this->playerState->inspiration)->toBe(0)
            ->and($this->playerState->coordination)->toBe(0)
            ->and($this->playerState->ingenuity)->toBe(-1)
            ->and($this->playerState->research)->toBe(0)
            ->and($this->playerState->staging_discs)->toBe(0)
            ->and($this->playerState->has_passed)->toBeFalse();
    });

    test('it grants reputation rewards correctly', function () {
        $this->playerState->grantReward(Reward::Reputation);
        
        expect($this->playerState->reputation)->toBe(1);
        
        // Test hitting reputation 10 grants impact token
        for ($i = 1; $i < 10; $i++) {
            $this->playerState->grantReward(Reward::Reputation);
        }
        
        expect($this->playerState->reputation)->toBe(10)
            ->and($this->playerState->unused_impact_tokens)->toBe(1);
    });

    test('it handles reputation cycling at maximum', function () {
        // Set reputation to 12
        for ($i = 0; $i < 12; $i++) {
            $this->playerState->grantReward(Reward::Reputation);
        }
        
        // Next reputation should cycle back to 10
        $this->playerState->grantReward(Reward::Reputation);
        
        expect($this->playerState->reputation)->toBe(10);
    });

    test('it grants research rewards with cap', function () {
        // Grant 12 research (should cap at 10)
        for ($i = 0; $i < 12; $i++) {
            $this->playerState->grantReward(Reward::Research);
        }
        
        expect($this->playerState->research)->toBe(10);
    });

    test('it grants ingenuity and triggers vessel launches', function () {
        $initialIngenuity = $this->playerState->ingenuity; // -1
        
        $this->playerState->grantReward(Reward::Ingenuity);
        
        expect($this->playerState->ingenuity)->toBe($initialIngenuity + 1)
            ->and($this->playerState->vessel_to_launch)->toBeString(); // Should have vessel to launch at ingenuity 0
    });

    test('it calculates attribute levels correctly', function () {
        // Test level 1 (values 0-1)
        expect($this->playerState->getRecruitmentLevel())->toBe(1); // reputation = 0
        
        // Test level 2 (values 2-3)
        $this->playerState->reputation = 2;
        expect($this->playerState->getRecruitmentLevel())->toBe(2);
        
        // Test level 3 (values 4-6)
        $this->playerState->reputation = 5;
        expect($this->playerState->getRecruitmentLevel())->toBe(3);
        
        // Test level 4 (values 7-9)
        $this->playerState->reputation = 8;
        expect($this->playerState->getRecruitmentLevel())->toBe(4);
        
        // Test level 5 (values 10+)
        $this->playerState->reputation = 10;
        expect($this->playerState->getRecruitmentLevel())->toBe(5);
    });

    test('it handles all attribute level calculations', function () {
        $this->playerState->inspiration = 3;
        $this->playerState->coordination = 6;
        $this->playerState->ingenuity = 9;
        
        expect($this->playerState->getEffortLevel())->toBe(2) // inspiration = 3
            ->and($this->playerState->getReassignmentLevel())->toBe(3) // coordination = 6
            ->and($this->playerState->getTechnologyLevel())->toBe(4); // ingenuity = 9
    });

    test('it throws exception for invalid attribute names', function () {
        expect(fn () => $this->playerState->getLevel('invalid'))
            ->toThrow(InvalidArgumentException::class, 'Invalid attribute: invalid');
    });

    test('it grants lowest attribute boost reward', function () {
        // Set different attribute values
        $this->playerState->reputation = 5;
        $this->playerState->inspiration = 3;
        $this->playerState->coordination = 4;
        $this->playerState->ingenuity = 2; // This should be lowest after adjustment
        
        $this->playerState->grantReward(Reward::LowestAttributeBoost);
        
        // Ingenuity should have been boosted (was lowest at 2)
        expect($this->playerState->ingenuity)->toBe(3);
    });

    test('it grants any attribute boost points', function () {
        $this->playerState->grantReward(Reward::AnyAttributeBoost);
        
        expect($this->playerState->available_stat_points)->toBe(1);
    });

    test('it grants promotion rewards', function () {
        $this->playerState->grantReward(Reward::Promotion);
        
        expect($this->playerState->available_promotions)->toBe(1);
    });

    test('it grants impact tokens directly', function () {
        $this->playerState->grantReward(Reward::Impact);
        
        expect($this->playerState->unused_impact_tokens)->toBe(1);
    });

    test('it grants staging discs', function () {
        $this->playerState->grantReward(Reward::Disc);
        
        expect($this->playerState->staging_discs)->toBe(1);
    });

    test('it manages vessels array', function () {
        expect($this->playerState->vessels)->toBeArray()
            ->and($this->playerState->vessels)->toHaveCount(3); // PlayerJoined creates 3 vessels
    });

    test('it tracks turn state correctly', function () {
        expect($this->playerState->has_passed)->toBeFalse()
            ->and($this->playerState->activation_disc_ids)->toBeArray()
            ->and($this->playerState->impact_marker_ids)->toBeArray();
    });
});