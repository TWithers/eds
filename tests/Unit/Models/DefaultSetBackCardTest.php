<?php

use App\Models\DefaultSetBackCard;

describe('DefaultSetBackCard Model', function () {
    test('it loads all setback cards from sushi data', function () {
        $setbackCards = DefaultSetBackCard::all();
        
        expect($setbackCards)->toHaveCount(6)
            ->and($setbackCards->first())->toBeInstanceOf(DefaultSetBackCard::class);
    });

    test('it has required attributes for each setback card', function () {
        $setbackCard = DefaultSetBackCard::first();
        
        expect($setbackCard->id)->toBeInt()
            ->and($setbackCard->image_path)->toBeString()
            ->and($setbackCard->name)->toBeString()
            ->and($setbackCard->description)->toBeString()
            ->and($setbackCard->handler)->toBeString();
    });

    test('it contains expected setback cards', function () {
        $setbackNames = DefaultSetBackCard::pluck('name')->toArray();
        
        expect($setbackNames)->toContain('Exhaustion')
            ->and($setbackNames)->toContain('Tsunami')
            ->and($setbackNames)->toContain('Volcanic Activity')
            ->and($setbackNames)->toContain('Protected Waters')
            ->and($setbackNames)->toContain('Government Intervention')
            ->and($setbackNames)->toContain('Funding Shortage');
    });

    test('it has valid image paths', function () {
        $setbackCards = DefaultSetBackCard::all();
        
        foreach ($setbackCards as $card) {
            expect($card->image_path)->toStartWith('resources/images/goals/')
                ->and($card->image_path)->toEndWith('.jpg');
        }
    });

    test('it has unique handlers for each setback', function () {
        $handlers = DefaultSetBackCard::pluck('handler')->toArray();
        $uniqueHandlers = array_unique($handlers);
        
        expect($handlers)->toHaveCount(count($uniqueHandlers));
    });

    test('it can find specific setback cards by id', function () {
        $exhaustionSetback = DefaultSetBackCard::find(1);
        
        expect($exhaustionSetback->name)->toBe('Exhaustion')
            ->and($exhaustionSetback->handler)->toBe('ExhaustionHandler');
    });

    test('it has descriptive content for game mechanics', function () {
        $setbackCards = DefaultSetBackCard::all();
        
        foreach ($setbackCards as $card) {
            expect($card->description)->not->toBeEmpty()
                ->and(strlen($card->description))->toBeGreaterThan(20); // Ensure substantial descriptions
        }
    });
});