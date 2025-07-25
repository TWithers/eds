<?php

use App\Models\Journal;
use App\Services\Game\GameEngine;

beforeEach(function () {
    // Seed specialists and journals for testing
    $this->artisan('db:seed', ['--class' => 'SpecialistSeeder']);
    $this->artisan('db:seed', ['--class' => 'JournalSeeder']);
});

test('game sets up journals correctly on creation', function () {
    $game = GameEngine::createGame('Test Game');

    // Check that 4 starter journals are available
    $availableJournals = $game->getAvailableJournals();
    expect($availableJournals)->toHaveCount(4);

    // Check that all available journals are starter journals
    $journals = Journal::whereIn('id', $availableJournals)->get();
    expect($journals->every(fn ($journal) => $journal->is_starter))->toBeTrue();

    // Check that journal deck contains regular journals
    $journalDeck = $game->getJournalDeck();
    expect($journalDeck)->toHaveCount(24);

    $deckJournals = Journal::whereIn('id', $journalDeck)->get();
    expect($deckJournals->every(fn ($journal) => ! $journal->is_starter))->toBeTrue();
});

test('can take a journal and it gets replenished', function () {
    $game = GameEngine::createGame('Test Game');

    $initialAvailable = $game->getAvailableJournals();
    $initialDeckSize = count($game->getJournalDeck());

    // Take the first available journal
    $journalToTake = $initialAvailable[0];
    $success = $game->takeJournal($journalToTake);

    expect($success)->toBeTrue();

    // Check that available journals still has 4 items
    $newAvailable = $game->getAvailableJournals();
    expect($newAvailable)->toHaveCount(4);

    // Check that the taken journal is not in available anymore
    expect($newAvailable)->not->toContain($journalToTake);

    // Check that deck size decreased by 1
    $newDeckSize = count($game->getJournalDeck());
    expect($newDeckSize)->toBe($initialDeckSize - 1);
});

test('cannot take unavailable journal', function () {
    $game = GameEngine::createGame('Test Game');

    $availableJournals = $game->getAvailableJournals();

    // Try to take a journal that's not available (use a non-existent ID)
    $success = $game->takeJournal(999);

    expect($success)->toBeFalse();

    // Check that available journals remain unchanged
    $newAvailable = $game->getAvailableJournals();
    expect($newAvailable)->toBe($availableJournals);
});

test('journal system works when deck runs out', function () {
    $game = GameEngine::createGame('Test Game');

    // Take all journals until deck is empty
    for ($i = 0; $i < 24; $i++) {
        $available = $game->getAvailableJournals();
        if (! empty($available)) {
            $game->takeJournal($available[0]);
        }
    }

    // Now deck should be empty
    expect($game->getJournalDeck())->toBeEmpty();

    // Take one more journal - should succeed but not replenish
    $available = $game->getAvailableJournals();
    $initialCount = count($available);

    if (! empty($available)) {
        $success = $game->takeJournal($available[0]);
        expect($success)->toBeTrue();

        // Available count should decrease by 1 with no replenishment
        $newAvailable = $game->getAvailableJournals();
        expect(count($newAvailable))->toBe($initialCount - 1);
    }
});

test('get available journals with data returns full journal objects', function () {
    $game = GameEngine::createGame('Test Game');

    $journalsWithData = $game->getAvailableJournalsWithData();

    expect($journalsWithData)->toHaveCount(4);

    // Check that each item has journal data
    foreach ($journalsWithData as $journal) {
        expect($journal)->toHaveKey('title');
        expect($journal)->toHaveKey('research_cost');
        expect($journal)->toHaveKey('field_symbols');
        expect($journal)->toHaveKey('immediate_rewards');
        expect($journal)->toHaveKey('is_starter');
        expect($journal['is_starter'])->toBeTrue();
    }
});

test('journal setup creates correct number of journals', function () {
    // Check that seeder created correct number of journals
    $starterJournals = Journal::where('is_starter', true)->count();
    $regularJournals = Journal::where('is_starter', false)->count();

    expect($starterJournals)->toBe(8);
    expect($regularJournals)->toBe(24);
});

test('journal seeder creates journals with required fields', function () {
    $journal = Journal::where('is_starter', true)->first();

    expect($journal->title)->toBeString();
    expect($journal->research_cost)->toBeInt();
    expect($journal->field_symbols)->toBeArray();
    expect($journal->immediate_rewards)->toBeArray();
    expect($journal->image_path)->toBeString();
    expect($journal->is_starter)->toBeTrue();
});
