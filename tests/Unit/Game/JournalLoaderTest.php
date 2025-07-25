<?php

namespace Tests\Unit\Game;

use App\Game\JournalCollection;
use App\Game\JournalLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class JournalLoaderTest extends TestCase
{
    use RefreshDatabase;

    private string $testDataPath;

    private string $testAnchorDataPath;

    private array $sampleJournalData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDataPath = resource_path('data/journals.json');
        $this->testAnchorDataPath = resource_path('data/anchor-journals.json');
        $this->sampleJournalData = $this->createSampleJournalData();

        // Clear cache before each test
        JournalLoader::clearCache();
    }

    protected function tearDown(): void
    {
        // Clean up test files if they exist
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }
        if (File::exists($this->testAnchorDataPath)) {
            File::delete($this->testAnchorDataPath);
        }

        // Clear cache after each test
        JournalLoader::clearCache();

        parent::tearDown();
    }

    private function createSampleJournalData(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Organic Casing for Deep-Sea Exploration',
                'research_cost' => 2,
                'symbol_types' => ['brown_x'],
                'immediate_rewards' => [
                    'player' => ['ingenuity', 'ingenuity', 'promotion'],
                    'others' => ['ingenuity'],
                ],
                'end_game_points' => 0,
                'journal_actions' => [],
                'image_path' => '/images/journals/1-organic-casing.jpg',
                'is_starter' => true,
            ],
            [
                'id' => 2,
                'title' => 'Uncharted Deep-Sea Organic Life',
                'research_cost' => 0,
                'symbol_types' => ['blue_up_arrows', 'brown_x'],
                'immediate_rewards' => [
                    'player' => ['promotion'],
                    'others' => ['ingenuity'],
                ],
                'end_game_points' => 1,
                'journal_actions' => [],
                'image_path' => '/images/journals/2-uncharted-life.jpg',
                'is_starter' => true,
            ],
            [
                'id' => 3,
                'title' => 'Advanced Pressure-Venting Technology',
                'research_cost' => 2,
                'symbol_types' => ['blue_up_arrows', 'yellow_circle'],
                'immediate_rewards' => [
                    'player' => ['ingenuity', 'ingenuity'],
                    'others' => [],
                ],
                'end_game_points' => 2,
                'journal_actions' => [],
                'image_path' => '/images/journals/3-pressure-venting.jpg',
                'is_starter' => false,
            ],
            [
                'id' => 4,
                'title' => 'Mobile Techniques for Underwater Exploration',
                'research_cost' => 3,
                'symbol_types' => ['yellow_circle', 'green_diamond'],
                'immediate_rewards' => [
                    'player' => ['coordination', 'promotion'],
                    'others' => [],
                ],
                'end_game_points' => 0,
                'journal_actions' => ['travel_extra'],
                'image_path' => '/images/journals/4-mobile-techniques.jpg',
                'is_starter' => false,
            ],
            [
                'id' => 5,
                'title' => 'Protecting Threatened Marine Habitats',
                'research_cost' => 4,
                'symbol_types' => ['yellow_circle', 'green_diamond'],
                'immediate_rewards' => [
                    'player' => ['reputation', 'reputation', 'promotion'],
                    'others' => [],
                ],
                'end_game_points' => 0,
                'journal_actions' => ['conserve_at_depth', 'conserve_at_depth'],
                'image_path' => '/images/journals/5-marine-habitats.jpg',
                'is_starter' => false,
            ],
        ];
    }

    private function createSampleAnchorData(): array
    {
        return [
            [
                'id' => 100,
                'title' => 'Anchor Journal 1',
                'research_cost' => 0,
                'symbol_types' => ['blue_up_arrows'],
                'immediate_rewards' => ['player' => [], 'others' => []],
                'end_game_points' => 4,
                'journal_actions' => [],
                'image_path' => '/images/journals/anchor-1.jpg',
                'is_starter' => false,
            ],
            [
                'id' => 101,
                'title' => 'Anchor Journal 2',
                'research_cost' => 3,
                'symbol_types' => ['brown_x', 'green_diamond'],
                'immediate_rewards' => ['player' => [], 'others' => []],
                'end_game_points' => 2,
                'journal_actions' => ['promote', 'promote'],
                'image_path' => '/images/journals/anchor-2.jpg',
                'is_starter' => false,
            ],
        ];
    }

    private function createTestDataFile(?array $data = null): void
    {
        $data = $data ?? $this->sampleJournalData;

        // Ensure the directory exists
        File::ensureDirectoryExists(dirname($this->testDataPath));

        File::put($this->testDataPath, json_encode($data, JSON_PRETTY_PRINT));
    }

    private function createTestAnchorDataFile(?array $data = null): void
    {
        $data = $data ?? $this->createSampleAnchorData();

        // Ensure the directory exists
        File::ensureDirectoryExists(dirname($this->testAnchorDataPath));

        File::put($this->testAnchorDataPath, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function test_load_returns_empty_collection_when_file_does_not_exist()
    {
        // Ensure file doesn't exist
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }

        $collection = JournalLoader::load();

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_load_returns_collection_from_file_when_available()
    {
        $this->createTestDataFile();

        $collection = JournalLoader::load();

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertCount(5, $collection);

        $stats = $collection->getStatistics();
        $this->assertEquals(2, $stats['starters']);
        $this->assertEquals(3, $stats['regulars']);
    }

    public function test_load_combines_regular_and_anchor_journals()
    {
        $this->createTestDataFile();
        $this->createTestAnchorDataFile();

        $collection = JournalLoader::load();

        $this->assertCount(7, $collection); // 5 regular + 2 anchor

        $stats = $collection->getStatistics();
        $this->assertEquals(2, $stats['anchors']);
        $this->assertEquals(2, $stats['starters']);
        $this->assertEquals(3, $stats['regulars']);
    }

    public function test_load_caches_data_after_first_load()
    {
        $this->createTestDataFile();

        // First load should cache the data
        $this->assertFalse(JournalLoader::isCached());

        $collection1 = JournalLoader::load();

        $this->assertTrue(JournalLoader::isCached());

        // Delete the file to ensure second load comes from cache
        File::delete($this->testDataPath);

        $collection2 = JournalLoader::load();

        $this->assertCount(5, $collection2); // Should still work from cache
    }

    public function test_load_uses_cache_when_available()
    {
        // Manually put data in cache
        Cache::put('journal_collection_data', $this->sampleJournalData, 3600);

        // Don't create file - should load from cache only
        $collection = JournalLoader::load();

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertCount(5, $collection);
    }

    public function test_load_regular_returns_only_regular_journals()
    {
        $this->createTestDataFile();
        $this->createTestAnchorDataFile();

        $regularCollection = JournalLoader::loadRegular();
        $allCollection = JournalLoader::load();

        $this->assertCount(5, $regularCollection); // Only from journals.json
        $this->assertCount(7, $allCollection); // Regular + anchor

        foreach ($regularCollection as $journal) {
            $this->assertFalse($journal->isAnchor());
        }
    }

    public function test_load_anchors_returns_only_anchor_journals()
    {
        $this->createTestDataFile();
        $this->createTestAnchorDataFile();

        $anchorCollection = JournalLoader::loadAnchors();

        $this->assertCount(2, $anchorCollection);

        foreach ($anchorCollection as $journal) {
            $this->assertTrue($journal->isAnchor());
        }
    }

    public function test_load_starters_returns_only_starter_journals()
    {
        $this->createTestDataFile();

        $starterCollection = JournalLoader::loadStarters();

        $this->assertCount(2, $starterCollection);

        foreach ($starterCollection as $journal) {
            $this->assertTrue($journal->isStarter());
        }
    }

    public function test_load_with_shuffle_shuffles_journals()
    {
        $this->createTestDataFile();

        $collection1 = JournalLoader::loadWithShuffle(12345);
        $collection2 = JournalLoader::loadWithShuffle(12345);
        $collection3 = JournalLoader::loadWithShuffle(54321);

        // Same seed should produce same order
        $this->assertEquals($collection1->toArray(), $collection2->toArray());

        // Different seed should likely produce different order
        $this->assertNotEquals($collection1->toArray(), $collection3->toArray());
    }

    public function test_load_and_validate_succeeds_with_complete_collection()
    {
        // Create complete collection data
        $completeData = [];

        // Add 8 starters
        for ($i = 1; $i <= 8; $i++) {
            $completeData[] = [
                'id' => $i,
                'title' => "Starter Journal $i",
                'research_cost' => 1,
                'is_starter' => true,
            ];
        }

        // Add 32 regulars
        for ($i = 9; $i <= 40; $i++) {
            $completeData[] = [
                'id' => $i,
                'title' => "Regular Journal $i",
                'research_cost' => 2,
                'is_starter' => false,
            ];
        }

        $this->createTestDataFile($completeData);

        $collection = JournalLoader::loadAndValidate();

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertTrue($collection->isComplete());
    }

    public function test_load_and_validate_throws_exception_with_incomplete_collection()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Invalid journal collection/');

        // Create incomplete data (only 2 starters, 3 regulars)
        $this->createTestDataFile();

        JournalLoader::loadAndValidate();
    }

    public function test_load_by_research_cost_filters_correctly()
    {
        $this->createTestDataFile();

        $freeJournals = JournalLoader::loadByResearchCost(0);
        $expensiveJournals = JournalLoader::loadByResearchCost(4);

        $this->assertCount(1, $freeJournals);
        $this->assertCount(1, $expensiveJournals);

        foreach ($freeJournals as $journal) {
            $this->assertEquals(0, $journal->getResearchCost());
        }

        foreach ($expensiveJournals as $journal) {
            $this->assertEquals(4, $journal->getResearchCost());
        }
    }

    public function test_load_by_symbol_filters_correctly()
    {
        $this->createTestDataFile();

        $brownXJournals = JournalLoader::loadBySymbol('brown_x');
        $greenDiamondJournals = JournalLoader::loadBySymbol('green_diamond');

        $this->assertCount(2, $brownXJournals);
        $this->assertCount(2, $greenDiamondJournals);

        foreach ($brownXJournals as $journal) {
            $this->assertTrue($journal->requiresSymbol('brown_x'));
        }
    }

    public function test_load_with_action_filters_correctly()
    {
        $this->createTestDataFile();

        $travelJournals = JournalLoader::loadWithAction('travel_extra');
        $conserveJournals = JournalLoader::loadWithAction('conserve_at_depth');

        $this->assertCount(1, $travelJournals);
        $this->assertCount(1, $conserveJournals);

        foreach ($travelJournals as $journal) {
            $this->assertTrue($journal->hasAction('travel_extra'));
        }
    }

    public function test_clear_cache_removes_cached_data()
    {
        $this->createTestDataFile();

        // Load to populate cache
        JournalLoader::load();
        $this->assertTrue(JournalLoader::isCached());

        // Clear cache
        $result = JournalLoader::clearCache();

        $this->assertTrue($result);
        $this->assertFalse(JournalLoader::isCached());
    }

    public function test_refresh_cache_loads_fresh_data()
    {
        $this->createTestDataFile($this->sampleJournalData);

        // Load initial data
        $collection1 = JournalLoader::load();
        $this->assertCount(5, $collection1);

        // Update file with different data
        $newData = [
            [
                'id' => 100,
                'title' => 'New Journal',
                'research_cost' => 1,
                'is_starter' => true,
            ],
        ];

        $this->createTestDataFile($newData);

        // Refresh cache should load new data
        $collection2 = JournalLoader::refreshCache();

        $this->assertCount(1, $collection2);
        $this->assertEquals('New Journal', $collection2->first()->getTitle());
    }

    public function test_is_cached_returns_correct_status()
    {
        $this->assertFalse(JournalLoader::isCached());

        Cache::put('journal_collection_data', [], 3600);

        $this->assertTrue(JournalLoader::isCached());
    }

    public function test_get_cache_info_returns_comprehensive_data()
    {
        $this->createTestDataFile();

        $info = JournalLoader::getCacheInfo();

        $this->assertIsArray($info);
        $this->assertArrayHasKey('is_cached', $info);
        $this->assertArrayHasKey('cache_key', $info);
        $this->assertArrayHasKey('cache_ttl', $info);
        $this->assertArrayHasKey('regular_file_path', $info);
        $this->assertArrayHasKey('anchor_file_path', $info);
        $this->assertArrayHasKey('regular_file_exists', $info);
        $this->assertArrayHasKey('anchor_file_exists', $info);
        $this->assertArrayHasKey('regular_file_modified', $info);

        $this->assertFalse($info['is_cached']); // No cache yet
        $this->assertTrue($info['regular_file_exists']);
        $this->assertFalse($info['anchor_file_exists']);
        $this->assertIsInt($info['regular_file_modified']);
    }

    public function test_get_loaded_journal_statistics_returns_comprehensive_stats()
    {
        $this->createTestDataFile();

        $stats = JournalLoader::getLoadedJournalStatistics();

        $this->assertArrayHasKey('total_journals', $stats);
        $this->assertArrayHasKey('starters', $stats);
        $this->assertArrayHasKey('regulars', $stats);
        $this->assertArrayHasKey('is_cached', $stats);
        $this->assertArrayHasKey('is_complete', $stats);

        $this->assertEquals(5, $stats['total_journals']);
        $this->assertEquals(2, $stats['starters']);
        $this->assertEquals(3, $stats['regulars']);
        $this->assertFalse($stats['is_complete']);
    }

    public function test_preload_cache_successfully_loads_and_caches_data()
    {
        $this->createTestDataFile();

        $this->assertFalse(JournalLoader::isCached());

        $result = JournalLoader::preloadCache();

        $this->assertTrue($result);
        $this->assertTrue(JournalLoader::isCached());
    }

    public function test_preload_cache_handles_missing_file()
    {
        // Don't create file, so loading will return empty collection but still succeeds
        $result = JournalLoader::preloadCache();

        $this->assertTrue($result); // Succeeds because it creates empty collection
    }

    public function test_handles_invalid_json_gracefully()
    {
        // Create file with invalid JSON
        File::ensureDirectoryExists(dirname($this->testDataPath));
        File::put($this->testDataPath, 'invalid json content');

        $collection = JournalLoader::load();

        $this->assertInstanceOf(JournalCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_validates_journal_data_structure()
    {
        // Create file with invalid structure (missing required fields)
        $invalidData = [
            [
                'id' => 1,
                'title' => 'Valid Journal',
                'research_cost' => 2,
            ],
            [
                // Missing required fields
                'title' => 'Invalid Journal',
                'research_cost' => 1,
            ],
            [
                'id' => 3,
                // Missing title
                'research_cost' => 0,
            ],
        ];

        $this->createTestDataFile($invalidData);

        $collection = JournalLoader::load();

        // Should only load the valid journal
        $this->assertCount(1, $collection);
        $this->assertEquals('Valid Journal', $collection->first()->getTitle());
    }

    public function test_validates_data_types()
    {
        // Create file with invalid data types
        $invalidData = [
            [
                'id' => 'not_an_integer', // Should be int
                'title' => 'Invalid ID Type',
                'research_cost' => 2,
            ],
            [
                'id' => 2,
                'title' => 123, // Should be string
                'research_cost' => 1,
            ],
            [
                'id' => 3,
                'title' => 'Negative Cost',
                'research_cost' => -1, // Should be non-negative
            ],
        ];

        $this->createTestDataFile($invalidData);

        $collection = JournalLoader::load();

        // Should load no journals due to validation failures
        $this->assertCount(0, $collection);
    }
}
