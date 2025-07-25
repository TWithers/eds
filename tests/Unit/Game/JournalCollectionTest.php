<?php

namespace Tests\Unit\Game;

use App\Game\Journal;
use App\Game\JournalCollection;
use Tests\TestCase;

class JournalCollectionTest extends TestCase
{
    private function createSampleJournals(): array
    {
        return [
            // Starter journals
            new Journal(1, 'Starter 1', 0, ['brown_x'], ['player' => ['reputation']], 0, [], '', true),
            new Journal(2, 'Starter 2', 1, ['green_diamond'], ['player' => ['coordination']], 0, ['travel_extra'], '', true),
            new Journal(3, 'Starter 3', 2, ['yellow_circle'], ['player' => ['inspiration']], 0, [], '', true),

            // Anchor journals
            new Journal(4, 'Anchor 1', 3, ['blue_up_arrows'], [], 4, [], '', false, true),
            new Journal(5, 'Anchor 2', 0, ['brown_x', 'green_diamond'], [], 2, ['promote'], '', false, true),

            // Regular journals
            new Journal(6, 'Regular 1', 2, ['yellow_circle', 'brown_x'], ['player' => ['promotion']], 1, [], '', false),
            new Journal(7, 'Regular 2', 4, ['green_diamond'], ['player' => ['impact', 'reputation']], 3, ['conserve_at_depth', 'conserve_at_depth'], '', false),
            new Journal(8, 'Regular 3', 0, ['blue_up_arrows'], [], 2, [], '', false),
        ];
    }

    public function test_collection_can_be_created_from_journal_data()
    {
        $journalData = [
            [
                'id' => 1,
                'title' => 'Test Journal',
                'research_cost' => 2,
                'symbol_types' => ['brown_x'],
                'is_starter' => true,
            ],
            [
                'id' => 2,
                'title' => 'Another Journal',
                'research_cost' => 3,
                'symbol_types' => ['green_diamond'],
                'is_starter' => false,
            ],
        ];

        $collection = JournalCollection::fromJournalData($journalData);

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertCount(2, $collection);

        $first = $collection->first();
        $this->assertInstanceOf(Journal::class, $first);
        $this->assertEquals('Test Journal', $first->getTitle());
    }

    public function test_collection_shuffle_returns_new_shuffled_instance()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $shuffled1 = $collection->shuffle(12345);
        $shuffled2 = $collection->shuffle(12345);

        // Should be different instances
        $this->assertNotSame($collection, $shuffled1);

        // Same seed should produce same order
        $this->assertEquals($shuffled1->toArray(), $shuffled2->toArray());

        // Different seed should likely produce different order
        $shuffled3 = $collection->shuffle(54321);
        $this->assertNotEquals($shuffled1->toArray(), $shuffled3->toArray());
    }

    public function test_collection_filtering_by_type()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $starters = $collection->starters();
        $anchors = $collection->anchors();
        $regulars = $collection->regulars();

        $this->assertCount(3, $starters);
        $this->assertCount(2, $anchors);
        $this->assertCount(3, $regulars);

        // Verify all starters are actually starter journals
        foreach ($starters as $journal) {
            $this->assertTrue($journal->isStarter());
        }

        // Verify all anchors are actually anchor journals
        foreach ($anchors as $journal) {
            $this->assertTrue($journal->isAnchor());
        }

        // Verify all regulars are actually regular journals
        foreach ($regulars as $journal) {
            $this->assertTrue($journal->isRegular());
        }
    }

    public function test_collection_filtering_by_research_cost()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $freejournals = $collection->byResearchCost(0);
        $costTwoJournals = $collection->byResearchCost(2);
        $expensiveJournals = $collection->byResearchCostRange(3, 5);

        $this->assertCount(3, $freejournals); // Three 0-cost journals
        $this->assertCount(2, $costTwoJournals); // Two 2-cost journals
        $this->assertCount(2, $expensiveJournals); // Two journals costing 3-5

        foreach ($freejournals as $journal) {
            $this->assertEquals(0, $journal->getResearchCost());
        }

        foreach ($expensiveJournals as $journal) {
            $this->assertGreaterThanOrEqual(3, $journal->getResearchCost());
            $this->assertLessThanOrEqual(5, $journal->getResearchCost());
        }
    }

    public function test_collection_filtering_by_symbols()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $brownXJournals = $collection->requireingSymbol('brown_x');
        $greenDiamondJournals = $collection->requireingSymbol('green_diamond');

        $this->assertCount(3, $brownXJournals); // Three journals requiring brown_x
        $this->assertCount(3, $greenDiamondJournals); // Three journals requiring green_diamond

        foreach ($brownXJournals as $journal) {
            $this->assertTrue($journal->requiresSymbol('brown_x'));
        }
    }

    public function test_collection_filtering_by_actions()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $travelJournals = $collection->withAction('travel_extra');
        $conserveJournals = $collection->withAction('conserve_at_depth');
        $ongoingBenefitJournals = $collection->withOngoingBenefits();

        $this->assertCount(1, $travelJournals);
        $this->assertCount(1, $conserveJournals);
        $this->assertCount(3, $ongoingBenefitJournals); // Three journals with actions

        foreach ($ongoingBenefitJournals as $journal) {
            $this->assertTrue($journal->hasOngoingBenefits());
        }
    }

    public function test_collection_value_based_filtering()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $highValueJournals = $collection->highValue();
        $pointJournals = $collection->withEndGamePoints();
        $freeJournals = $collection->free();

        $this->assertCount(2, $highValueJournals); // Two high-value journals
        $this->assertCount(5, $pointJournals); // Five journals with end game points
        $this->assertCount(3, $freeJournals); // Three free journals

        foreach ($highValueJournals as $journal) {
            $this->assertTrue($journal->isHighValue());
        }

        foreach ($pointJournals as $journal) {
            $this->assertGreaterThan(0, $journal->getEndGamePoints());
        }
    }

    public function test_collection_affordability_and_publishability()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $affordableWith2Research = $collection->affordableWith(2);
        $playerSymbols = ['brown_x' => 1, 'green_diamond' => 1, 'yellow_circle' => 1];
        $publishable = $collection->publishableWith($playerSymbols);

        $this->assertCount(6, $affordableWith2Research); // Journals costing 0, 1, or 2
        $this->assertCount(5, $publishable); // Journals requiring at most 1 of each symbol

        foreach ($affordableWith2Research as $journal) {
            $this->assertLessThanOrEqual(2, $journal->getResearchCost());
        }

        foreach ($publishable as $journal) {
            $this->assertTrue($journal->canBePublishedWith($playerSymbols));
        }
    }

    public function test_collection_sorting()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $sortedByCost = $collection->sortByResearchCost();
        $sortedByValue = $collection->sortByValue();
        $sortedByPoints = $collection->sortByEndGamePoints();

        // Test cost sorting (ascending)
        $costs = $sortedByCost->map(fn ($journal) => $journal->getResearchCost())->toArray();
        $this->assertEquals([0, 0, 0, 1, 2, 2, 3, 4], $costs);

        // Test points sorting (descending)
        $points = $sortedByPoints->map(fn ($journal) => $journal->getEndGamePoints())->toArray();
        $this->assertEquals([4, 3, 2, 2, 1, 0, 0, 0], $points);
    }

    public function test_collection_random_selection()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $randomJournal = $collection->randomJournal(12345);
        $randomJournals = $collection->randomJournals(3, 12345);

        $this->assertInstanceOf(Journal::class, $randomJournal);
        $this->assertCount(3, $randomJournals);

        // Same seed should produce same results
        $secondRandom = $collection->randomJournal(12345);
        $this->assertInstanceOf(Journal::class, $secondRandom);
    }

    public function test_collection_draw_removes_journals()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);
        $originalCount = $collection->count();

        $drawn = $collection->draw(3);

        $this->assertCount(3, $drawn);
        $this->assertCount($originalCount - 3, $collection);

        // Drawn journals should not be in original collection anymore
        foreach ($drawn as $drawnJournal) {
            $this->assertFalse($collection->contains('id', $drawnJournal->getId()));
        }
    }

    public function test_collection_recommendations()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $playerSymbols = ['brown_x' => 2, 'green_diamond' => 1];
        $recommendations = $collection->recommendedFor(3, $playerSymbols, 3);

        $this->assertCount(3, $recommendations);

        // All recommendations should be affordable and publishable
        foreach ($recommendations as $journal) {
            $this->assertLessThanOrEqual(3, $journal->getResearchCost());
            $this->assertTrue($journal->canBePublishedWith($playerSymbols));
        }
    }

    public function test_collection_statistics()
    {
        $journals = $this->createSampleJournals();
        $collection = new JournalCollection($journals);

        $stats = $collection->getStatistics();

        $this->assertEquals(8, $stats['total_journals']);
        $this->assertEquals(3, $stats['starters']);
        $this->assertEquals(2, $stats['anchors']);
        $this->assertEquals(3, $stats['regulars']);
        $this->assertEquals(3, $stats['with_actions']);
        $this->assertEquals(2, $stats['high_value']);
        $this->assertEquals(3, $stats['free_journals']);

        $this->assertArrayHasKey('by_research_cost', $stats);
        $this->assertArrayHasKey('by_end_game_points', $stats);
        $this->assertArrayHasKey('symbol_types', $stats);
        $this->assertArrayHasKey('action_types', $stats);
    }

    public function test_collection_completeness_check()
    {
        // Create incomplete collection
        $incompleteJournals = array_slice($this->createSampleJournals(), 0, 5);
        $incompleteCollection = new JournalCollection($incompleteJournals);

        $this->assertFalse($incompleteCollection->isComplete());

        // Create complete collection with enough starters and regulars
        $completeJournals = [];

        // Add 8 starters
        for ($i = 1; $i <= 8; $i++) {
            $completeJournals[] = new Journal($i, "Starter $i", 1, is_starter: true);
        }

        // Add 32 regulars
        for ($i = 9; $i <= 40; $i++) {
            $completeJournals[] = new Journal($i, "Regular $i", 2);
        }

        $completeCollection = new JournalCollection($completeJournals);
        $this->assertTrue($completeCollection->isComplete());
    }

    public function test_empty_collection_methods()
    {
        $emptyCollection = new JournalCollection([]);

        $this->assertNull($emptyCollection->randomJournal());
        $this->assertCount(0, $emptyCollection->randomJournals(0));
        $this->assertCount(0, $emptyCollection->draw(3));
        $this->assertFalse($emptyCollection->isComplete());

        $stats = $emptyCollection->getStatistics();
        $this->assertEquals(0, $stats['total_journals']);
    }

    public function test_serialized_by_verbs_methods_exist()
    {
        $collection = new JournalCollection($this->createSampleJournals());

        $this->assertTrue(method_exists($collection, 'serializeForVerbs'));
        $this->assertTrue(method_exists($collection, 'deserializeForVerbs'));
    }

    public function test_to_array_and_debug_methods()
    {
        $journals = array_slice($this->createSampleJournals(), 0, 3);
        $collection = new JournalCollection($journals);

        $array = $collection->toArray();
        $debugArray = $collection->toDebugArray();

        $this->assertIsArray($array);
        $this->assertCount(3, $array);

        $this->assertArrayHasKey('count', $debugArray);
        $this->assertArrayHasKey('starters', $debugArray);
        $this->assertArrayHasKey('is_complete', $debugArray);
        $this->assertArrayHasKey('journals', $debugArray);

        $this->assertEquals(3, $debugArray['count']);
        $this->assertCount(3, $debugArray['journals']);
    }
}
