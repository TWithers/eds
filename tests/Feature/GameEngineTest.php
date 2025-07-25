<?php

use App\Models\Game;
use App\Models\User;
use App\Services\Game\Exceptions\GameException;
use App\Services\Game\GameEngine;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('can create a new game', function () {
    $game = GameEngine::createGame('Test Game', 1, false);

    expect($game)->toBeInstanceOf(Game::class)
        ->and($game->name)->toBe('Test Game')
        ->and($game->scenario)->toBe(1)
        ->and($game->status)->toBe('setup')
        ->and($game->current_round)->toBe(1)
        ->and($game->current_phase)->toBe('preparation');
});

test('can add a player to a game', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    expect($gamePlayer->user_id)->toBe($this->user->id)
        ->and($gamePlayer->player_color)->toBe('red')
        ->and($gamePlayer->turn_order)->toBe(1)
        ->and($game->fresh()->current_players)->toBe(1);
});

test('player gets initial attributes when added', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    expect($gamePlayer->playerAttributes)->not->toBeNull()
        ->and($gamePlayer->playerAttributes->reputation)->toBe(0)
        ->and($gamePlayer->playerAttributes->inspiration)->toBe(1)
        ->and($gamePlayer->playerAttributes->coordination)->toBe(1)
        ->and($gamePlayer->playerAttributes->ingenuity)->toBe(1)
        ->and($gamePlayer->playerAttributes->research)->toBe(0);
});

test('player gets initial resources when added', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    expect($gamePlayer->resources)->not->toBeNull()
        ->and($gamePlayer->resources->discs_staging)->toBe(0)
        ->and($gamePlayer->resources->discs_board)->toBe(0)
        ->and($gamePlayer->resources->getVesselPositions())->toHaveCount(3);
});

test('cannot add player with same color twice', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $engine->addPlayer($user1, 'red');

    expect(fn () => $engine->addPlayer($user2, 'red'))
        ->toThrow(GameException::class, 'Color red is already taken');
});

test('cannot add more than 4 players', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $users = User::factory()->count(5)->create();
    $colors = ['red', 'blue', 'yellow', 'purple', 'green'];

    // Add 4 players successfully
    for ($i = 0; $i < 4; $i++) {
        $engine->addPlayer($users[$i], $colors[$i]);
    }

    // 5th player should fail
    expect(fn () => $engine->addPlayer($users[4], $colors[4]))
        ->toThrow(GameException::class, 'Game is full');
});

test('can start a game with players', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $engine->addPlayer($this->user, 'red');
    $engine->startGame();

    expect($game->fresh()->status)->toBe('playing');
});

test('cannot start game without players', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    expect(fn () => $engine->startGame())
        ->toThrow(GameException::class, 'Need at least 1 player to start');
});

test('mission 1 creates correct ocean boards', function () {
    $game = GameEngine::createGame('Test Game', 1);

    expect($game->oceanBoards)->toHaveCount(4);

    // Check board positions
    $seaStarBoard = $game->oceanBoards->where('position_x', 2)->where('position_y', 0)->first();
    $volcanicBoard = $game->oceanBoards->where('position_x', 1)->where('position_y', 0)->first();
    $randomZoneBoard = $game->oceanBoards->where('position_x', 3)->where('position_y', 0)->first();
    $lookingGlassBoard = $game->oceanBoards->where('position_x', 2)->where('position_y', 1)->first();

    expect($seaStarBoard)->not->toBeNull()
        ->and($volcanicBoard)->not->toBeNull()
        ->and($randomZoneBoard)->not->toBeNull()
        ->and($lookingGlassBoard)->not->toBeNull();
});

test('players receive arrival bonus when game starts', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');
    $initialResearch = $gamePlayer->playerAttributes->research;

    $engine->startGame();

    // Should get 1 research from Sea Star arrival bonus
    expect($gamePlayer->fresh()->playerAttributes->research)->toBe($initialResearch + 1);
});

test('game tracks current player correctly', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $gamePlayer = $engine->addPlayer($this->user, 'red');

    expect($game->fresh()->current_player_id)->toBe($this->user->id)
        ->and($engine->getCurrentPlayer()->id)->toBe($gamePlayer->id);
});

test('can advance to next player', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $player1 = $engine->addPlayer($user1, 'red');
    $player2 = $engine->addPlayer($user2, 'blue');

    expect($game->fresh()->current_player_id)->toBe($user1->id);

    $engine->advanceToNextPlayer();

    expect($game->fresh()->current_player_id)->toBe($user2->id);
});

test('player turn order wraps around', function () {
    $game = GameEngine::createGame('Test Game');
    $engine = new GameEngine($game);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $engine->addPlayer($user1, 'red');
    $engine->addPlayer($user2, 'blue');

    // Start with player 1
    expect($game->fresh()->current_player_id)->toBe($user1->id);

    // Advance to player 2
    $engine->advanceToNextPlayer();
    expect($game->fresh()->current_player_id)->toBe($user2->id);

    // Advance back to player 1 (wrap around)
    $engine->advanceToNextPlayer();
    expect($game->fresh()->current_player_id)->toBe($user1->id);
});
