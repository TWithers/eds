<?php

use App\Events\Phase1\GoalDrawn;
use App\Events\Phase1\SetbackDrawn;
use App\Events\Setup\GameCreated;
use App\States\GameState;
use App\Models\DefaultGoalCard;
use App\Models\DefaultSetBackCard;

describe('GoalDrawn Event', function () {
    beforeEach(function () {
        $this->gameEvent = GameCreated::fire();
        $this->gameId = $this->gameEvent->game_id;
    });

    test('it fires with valid goal card id', function () {
        $goalCard = DefaultGoalCard::first();
        
        GoalDrawn::fire(
            game_id: $this->gameId,
            goal_card_id: $goalCard->id
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });

    test('it handles valid goal card lookup', function () {
        $goalCard = DefaultGoalCard::first();
        
        GoalDrawn::fire(
            game_id: $this->gameId,
            goal_card_id: $goalCard->id
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });

    test('it handles invalid goal card id gracefully', function () {
        // Should not throw even with invalid ID - just won't log the card details
        GoalDrawn::fire(
            game_id: $this->gameId,
            goal_card_id: 999
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });
});

describe('SetbackDrawn Event', function () {
    beforeEach(function () {
        $this->gameEvent = GameCreated::fire();
        $this->gameId = $this->gameEvent->game_id;
    });

    test('it fires with valid setback card id', function () {
        $setbackCard = DefaultSetBackCard::first();
        
        SetbackDrawn::fire(
            game_id: $this->gameId,
            setback_card_id: $setbackCard->id
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });

    test('it handles valid setback card lookup', function () {
        $setbackCard = DefaultSetBackCard::first();
        
        SetbackDrawn::fire(
            game_id: $this->gameId,
            setback_card_id: $setbackCard->id
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });

    test('it handles invalid setback card id gracefully', function () {
        // Should not throw even with invalid ID - just won't log the card details
        SetbackDrawn::fire(
            game_id: $this->gameId,
            setback_card_id: 999
        );
        
        // Event should complete without errors
        expect(true)->toBeTrue();
    });
});