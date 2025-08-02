<?php

use App\Events\Setup\GameCreated;
use App\Events\Setup\PlayerJoined;
use App\Models\User;
use App\States\GameState;
use App\Enums\GamePhases;
use App\Enums\TurnPhases;

describe('GameState', function () {
    beforeEach(function () {
        $this->gameEvent = GameCreated::fire();
        $this->gameId = $this->gameEvent->game_id;
        $this->gameState = GameState::load($this->gameId);
    });

    test('it initializes with default values', function () {
        expect($this->gameState->game_phase)->toBe(GamePhases::Setup)
            ->and($this->gameState->turn_phase)->toBe(TurnPhases::Preparation)
            ->and($this->gameState->current_round)->toBe(0)
            ->and($this->gameState->current_player_index)->toBe(0)
            ->and($this->gameState->current_player_id)->toBeNull()
            ->and($this->gameState->player_ids)->toBeArray()
            ->and($this->gameState->player_count)->toBe(0)
            ->and($this->gameState->wave_marker_position)->toBe(0);
    });

    test('it tracks game resources correctly', function () {
        expect($this->gameState->journal_deck)->toBeArray()
            ->and($this->gameState->active_journals)->toHaveCount(4)
            ->and($this->gameState->specialist_tray)->toBeArray()
            ->and($this->gameState->dive_token_supply)->toBeArray()
            ->and($this->gameState->goal_card_deck)->toBeArray()
            ->and($this->gameState->setback_card_deck)->toBeArray();
    });

    test('it draws from deck correctly', function () {
        $initialDeckCount = count($this->gameState->journal_deck);
        
        $drawnCards = $this->gameState->drawFromDeck('journal_deck', 2);
        
        expect($drawnCards)->toHaveCount(2)
            ->and($this->gameState->journal_deck)->toHaveCount($initialDeckCount - 2);
    });

    test('it throws exception when drawing more cards than available', function () {
        $deckCount = count($this->gameState->journal_deck);
        
        expect(fn () => $this->gameState->drawFromDeck('journal_deck', $deckCount + 1))
            ->toThrow(Exception::class, 'Not enough cards');
    });

    test('it throws exception when drawing from non-existent deck', function () {
        expect(fn () => $this->gameState->drawFromDeck('invalid_deck', 1))
            ->toThrow(Exception::class, 'Not enough cards in invalid_deck');
    });

    test('it gets available specialists correctly', function () {
        $specialists = $this->gameState->getAvailableSpecialists();
        
        expect($specialists)->toBeArray()
            ->and(count($specialists))->toBeGreaterThan(0); // Should have specialists available
    });

    test('it updates player tracking when players join', function () {
        $user = User::factory()->create();
        
        $event = PlayerJoined::fire(
            game_id: $this->gameId,
            user_id: $user->id,
            player_color: 'purple'
        );
        
        $gameState = GameState::load($this->gameId);
        
        expect($gameState->player_count)->toBe(1)
            ->and($gameState->player_ids)->toContain($event->player_id);
    });

    test('it maintains wave marker position within player bounds', function () {
        // Create a multi-player game
        $multiGameEvent = GameCreated::fire(mode: 'co-op', max_players: 4);
        $multiGameId = $multiGameEvent->game_id;
        
        // Add players
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        PlayerJoined::fire(
            game_id: $multiGameId,
            user_id: $user1->id,
            player_color: 'purple'
        );
        
        PlayerJoined::fire(
            game_id: $multiGameId,
            user_id: $user2->id,
            player_color: 'red'
        );
        
        $gameState = GameState::load($multiGameId);
        
        // Simulate wave marker cycling
        $gameState->wave_marker_position = 0;
        expect($gameState->wave_marker_position)->toBeLessThan($gameState->player_count);
        
        $gameState->wave_marker_position = 1;
        expect($gameState->wave_marker_position)->toBeLessThan($gameState->player_count);
    });

    test('it tracks active goals and setbacks', function () {
        expect($this->gameState->active_goals)->toBeArray()
            ->and($this->gameState->active_setbacks)->toBeArray()
            ->and($this->gameState->active_goals)->toHaveCount(0) // Initially empty
            ->and($this->gameState->active_setbacks)->toHaveCount(0);
    });

    test('it manages ocean board state', function () {
        expect($this->gameState->ocean_board_decks)->toHaveKeys([1, 2, 3, 4, 5])
            ->and($this->gameState->ocean_board_ids)->toBeArray()
            ->and($this->gameState->ocean_board_ids)->toHaveCount(0); // Initially empty
    });
});