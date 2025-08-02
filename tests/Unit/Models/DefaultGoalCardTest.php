<?php

use App\Models\DefaultGoalCard;

describe('DefaultGoalCard Model', function () {
    test('it loads all goal cards from sushi data', function () {
        $goalCards = DefaultGoalCard::all();
        
        expect($goalCards)->toHaveCount(6)
            ->and($goalCards->first())->toBeInstanceOf(DefaultGoalCard::class);
    });

    test('it has required attributes for each goal card', function () {
        $goalCard = DefaultGoalCard::first();
        
        expect($goalCard->id)->toBeInt()
            ->and($goalCard->image_path)->toBeString()
            ->and($goalCard->name)->toBeString()
            ->and($goalCard->description)->toBeString()
            ->and($goalCard->handler)->toBeString();
    });

    test('it contains expected goal cards', function () {
        $goalNames = DefaultGoalCard::pluck('name')->toArray();
        
        expect($goalNames)->toContain('Scholarly')
            ->and($goalNames)->toContain('Thorough')
            ->and($goalNames)->toContain('Esteemed')
            ->and($goalNames)->toContain('Resourceful')
            ->and($goalNames)->toContain('Synergistic')
            ->and($goalNames)->toContain('Dedicated');
    });

    test('it has valid image paths', function () {
        $goalCards = DefaultGoalCard::all();
        
        foreach ($goalCards as $card) {
            expect($card->image_path)->toStartWith('resources/images/goals/')
                ->and($card->image_path)->toEndWith('.jpg');
        }
    });

    test('it has unique handlers for each goal', function () {
        $handlers = DefaultGoalCard::pluck('handler')->toArray();
        $uniqueHandlers = array_unique($handlers);
        
        expect($handlers)->toHaveCount(count($uniqueHandlers));
    });

    test('it can find specific goal cards by id', function () {
        $scholarlyGoal = DefaultGoalCard::find(1);
        
        expect($scholarlyGoal->name)->toBe('Scholarly')
            ->and($scholarlyGoal->handler)->toBe('ScholarlyHandler');
    });
});