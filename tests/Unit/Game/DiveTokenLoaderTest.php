<?php

namespace Tests\Unit\Game;

use App\Game\DiveTokenCollection;
use App\Game\DiveTokenLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DiveTokenLoaderTest extends TestCase
{
    use RefreshDatabase;

    private string $testDataPath;

    private array $sampleTokenData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDataPath = resource_path('data/dive-tokens.json');
        $this->sampleTokenData = [
            [
                'id' => 'test_token_1',
                'research' => 1,
                'count' => 5,
            ],
            [
                'id' => 'test_token_2',
                'research' => 2,
                'count' => 3,
                'option_type' => 'attribute_bonus',
                'option_value' => ['reputation' => 1],
            ],
        ];

        // Clear cache before each test
        DiveTokenLoader::clearCache();
    }

    protected function tearDown(): void
    {
        // Clean up test file if it exists
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }

        // Clear cache after each test
        DiveTokenLoader::clearCache();

        parent::tearDown();
    }

    private function createTestDataFile(?array $data = null): void
    {
        $data = $data ?? $this->sampleTokenData;

        // Ensure the directory exists
        File::ensureDirectoryExists(dirname($this->testDataPath));

        File::put($this->testDataPath, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function test_load_returns_empty_collection_when_file_does_not_exist()
    {
        // Ensure file doesn't exist
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }

        $collection = DiveTokenLoader::load();

        $this->assertInstanceOf(DiveTokenCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_load_returns_collection_from_file_when_available()
    {
        $this->createTestDataFile();

        $collection = DiveTokenLoader::load();

        $this->assertInstanceOf(DiveTokenCollection::class, $collection);
        $this->assertCount(8, $collection); // 5 + 3 = 8 tokens
    }

    public function test_load_caches_data_after_first_load()
    {
        $this->createTestDataFile();

        // First load should cache the data
        $this->assertFalse(DiveTokenLoader::isCached());

        $collection1 = DiveTokenLoader::load();

        $this->assertTrue(DiveTokenLoader::isCached());

        // Delete the file to ensure second load comes from cache
        File::delete($this->testDataPath);

        $collection2 = DiveTokenLoader::load();

        $this->assertCount(8, $collection2); // Should still work from cache
    }

    public function test_load_uses_cache_when_available()
    {
        // Manually put data in cache
        Cache::put('dive_tokens_data', $this->sampleTokenData, 3600);

        // Don't create file - should load from cache only
        $collection = DiveTokenLoader::load();

        $this->assertInstanceOf(DiveTokenCollection::class, $collection);
        $this->assertCount(8, $collection);
    }

    public function test_clear_cache_removes_cached_data()
    {
        $this->createTestDataFile();

        // Load to populate cache
        DiveTokenLoader::load();
        $this->assertTrue(DiveTokenLoader::isCached());

        // Clear cache
        $result = DiveTokenLoader::clearCache();

        $this->assertTrue($result);
        $this->assertFalse(DiveTokenLoader::isCached());
    }

    public function test_refresh_cache_loads_fresh_data()
    {
        $this->createTestDataFile($this->sampleTokenData);

        // Load initial data
        $collection1 = DiveTokenLoader::load();
        $this->assertCount(8, $collection1);

        // Update file with different data
        $newData = [
            [
                'id' => 'new_token',
                'research' => 5,
                'count' => 2,
            ],
        ];
        $this->createTestDataFile($newData);

        // Refresh cache should load new data
        $collection2 = DiveTokenLoader::refreshCache();

        $this->assertCount(2, $collection2); // New data has 2 tokens
    }

    public function test_is_cached_returns_correct_status()
    {
        $this->assertFalse(DiveTokenLoader::isCached());

        Cache::put('dive_tokens_data', [], 3600);

        $this->assertTrue(DiveTokenLoader::isCached());
    }

    public function test_get_cache_info_returns_comprehensive_data()
    {
        $this->createTestDataFile();

        $info = DiveTokenLoader::getCacheInfo();

        $this->assertIsArray($info);
        $this->assertArrayHasKey('is_cached', $info);
        $this->assertArrayHasKey('cache_key', $info);
        $this->assertArrayHasKey('cache_ttl', $info);
        $this->assertArrayHasKey('data_file_path', $info);
        $this->assertArrayHasKey('file_exists', $info);
        $this->assertArrayHasKey('file_modified', $info);

        $this->assertFalse($info['is_cached']); // No cache yet
        $this->assertTrue($info['file_exists']);
        $this->assertIsInt($info['file_modified']);
    }

    public function test_load_shuffled_returns_shuffled_collection()
    {
        $this->createTestDataFile();

        $collection1 = DiveTokenLoader::loadShuffled(12345);
        $collection2 = DiveTokenLoader::loadShuffled(12345);

        // Should return collections with same count
        $this->assertInstanceOf(DiveTokenCollection::class, $collection1);
        $this->assertInstanceOf(DiveTokenCollection::class, $collection2);
        $this->assertCount(8, $collection1); // 5 + 3 = 8 tokens from sample data
        $this->assertCount(8, $collection2);
    }

    public function test_load_and_validate_succeeds_with_complete_collection()
    {
        // Create data for exactly 36 tokens
        $completeData = [
            [
                'id' => 'complete_token',
                'research' => 1,
                'count' => 36,
            ],
        ];

        $this->createTestDataFile($completeData);

        $collection = DiveTokenLoader::loadAndValidate();

        $this->assertInstanceOf(DiveTokenCollection::class, $collection);
        $this->assertTrue($collection->isComplete());
    }

    public function test_load_and_validate_throws_exception_with_incomplete_collection()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid dive token collection: expected 36 tokens, got 8');

        $this->createTestDataFile(); // Creates only 8 tokens

        DiveTokenLoader::loadAndValidate();
    }

    public function test_handles_invalid_json_gracefully()
    {
        // Create file with invalid JSON
        File::ensureDirectoryExists(dirname($this->testDataPath));
        File::put($this->testDataPath, 'invalid json content');

        $collection = DiveTokenLoader::load();

        $this->assertInstanceOf(DiveTokenCollection::class, $collection);
        $this->assertCount(0, $collection);
    }

    public function test_validates_token_data_structure()
    {
        // Create file with invalid data structure
        $invalidData = [
            [
                'id' => 'valid_token',
                'research' => 1,
                'count' => 2,
            ],
            [
                // Missing required fields
                'research' => 2,
            ],
        ];

        $this->createTestDataFile($invalidData);

        $collection = DiveTokenLoader::load();

        $this->assertCount(0, $collection); // Should return empty due to validation failure
    }

    public function test_validates_data_types()
    {
        $invalidData = [
            [
                'id' => 123, // Should be string
                'research' => '1', // Should be int
                'count' => 'two', // Should be int
            ],
        ];

        $this->createTestDataFile($invalidData);

        $collection = DiveTokenLoader::load();

        $this->assertCount(0, $collection); // Should return empty due to validation failure
    }

    public function test_validates_value_ranges()
    {
        $invalidData = [
            [
                'id' => 'invalid_token',
                'research' => -1, // Should be >= 0
                'count' => 0, // Should be >= 1
            ],
        ];

        $this->createTestDataFile($invalidData);

        $collection = DiveTokenLoader::load();

        $this->assertCount(0, $collection); // Should return empty due to validation failure
    }
}
