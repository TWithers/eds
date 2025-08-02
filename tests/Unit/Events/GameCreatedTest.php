<?php

use App\Events\Setup\GameCreated;
use App\States\GameState;
use App\Enums\GamePhases;

describe('GameCreated Event', function () {
    test('it creates a game with default solo mode', function () {
        $event = GameCreated::fire();
        $state = GameState::load($event->game_id);

        expect($state->game_phase)->toBe(GamePhases::Setup)
            ->and($state->current_round)->toBe(0)
            ->and($state->player_count)->toBe(0)
            ->and($state->journal_deck)->toHaveCount(24) // Actual journal deck size
            ->and($state->active_journals)->toHaveCount(4)
            ->and($state->goal_card_deck)->toHaveCount(6)
            ->and($state->setback_card_deck)->toHaveCount(6);
    });

    test('it creates a cooperative game with specified parameters', function () {
        $event = GameCreated::fire(
            mission: 2,
            mode: 'co-op',
            max_players: 4
        );
        $state = GameState::load($event->game_id);

        expect($state->game_phase)->toBe(GamePhases::Setup)
            ->and($state->current_round)->toBe(0)
            ->and($state->player_count)->toBe(0);
    });

    test('it initializes specialist tray correctly', function () {
        $event = GameCreated::fire();
        $state = GameState::load($event->game_id);

        expect($state->specialist_tray)->toHaveKeys([1, 2, 3, 4, 5])
            ->and($state->specialist_tray[1])->toHaveCount(3) // 3 trays per tier
            ->and($state->specialist_tray[5])->toHaveCount(3); // Tier 5 should be shuffled
    });

    test('it initializes ocean board decks for all zones', function () {
        $event = GameCreated::fire();
        $state = GameState::load($event->game_id);

        expect($state->ocean_board_decks)->toHaveKeys([1, 2, 3, 4, 5])
            ->and($state->ocean_board_decks[1])->toBeArray()
            ->and($state->ocean_board_decks[5])->toBeArray();
    });

    test('it validates mission number constraints', function () {
        expect(fn () => GameCreated::fire(mission: 0))
            ->toThrow(AssertionError::class, 'Mission must be between 1 and 10');

        expect(fn () => GameCreated::fire(mission: 11))
            ->toThrow(AssertionError::class, 'Mission must be between 1 and 10');
    });

    test('it validates game mode constraints', function () {
        expect(fn () => GameCreated::fire(mode: 'invalid'))
            ->toThrow(AssertionError::class, 'Invalid game mode');
    });

    test('it validates max players constraints', function () {
        expect(fn () => GameCreated::fire(max_players: 0))
            ->toThrow(AssertionError::class, 'Max players must be between 1 and 4');

        expect(fn () => GameCreated::fire(max_players: 5))
            ->toThrow(AssertionError::class, 'Max players must be between 1 and 4');
    });
});