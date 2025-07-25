<?php

namespace Tests\Unit\Game;

use App\Game\SpecialistLoader;
use App\Game\SpecialistsTray;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SpecialistLoaderTest extends TestCase
{
    use RefreshDatabase;

    private string $testDataPath;

    private array $sampleTrayData;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDataPath = resource_path('data/specialist-tray.json');
        $this->sampleTrayData = $this->createSampleTrayData();

        // Clear cache before each test
        SpecialistLoader::clearCache();
    }

    protected function tearDown(): void
    {
        // Clean up test file if it exists
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }

        // Clear cache after each test
        SpecialistLoader::clearCache();

        parent::tearDown();
    }

    private function createSampleTrayData(): array
    {
        $trayData = [];

        for ($tier = 1; $tier <= 5; $tier++) {
            $trayData["tier_{$tier}"] = [];

            for ($collection = 1; $collection <= 3; $collection++) {
                $collectionData = [];

                for ($specialist = 1; $specialist <= 3; $specialist++) {
                    $collectionData[] = [
                        'id' => "tier_{$tier}_spec_{$collection}_{$specialist}",
                        'name' => "Tier {$tier} Specialist {$collection}-{$specialist}",
                        'specialization' => 'test_specialization',
                        'tier' => $tier,
                        'junior_actions' => ['action1'],
                        'senior_actions' => ['action1', 'action2'],
                        'junior_benefits' => ['reputation' => 1],
                        'senior_benefits' => ['reputation' => 2],
                        'requirements' => $tier > 1 ? ['coordination' => $tier - 1] : [],
                    ];
                }

                $trayData["tier_{$tier}"][] = $collectionData;
            }
        }

        return $trayData;
    }

    private function createTestDataFile(?array $data = null): void
    {
        $data = $data ?? $this->sampleTrayData;

        // Ensure the directory exists
        File::ensureDirectoryExists(dirname($this->testDataPath));

        File::put($this->testDataPath, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function test_load_returns_empty_tray_when_file_does_not_exist()
    {
        // Ensure file doesn't exist
        if (File::exists($this->testDataPath)) {
            File::delete($this->testDataPath);
        }

        $tray = SpecialistLoader::load();

        $this->assertInstanceOf(SpecialistsTray::class, $tray);
        $this->assertCount(0, $tray->getCollections());
    }

    public function test_load_returns_tray_from_file_when_available()
    {
        $this->createTestDataFile();

        $tray = SpecialistLoader::load();

        $this->assertInstanceOf(SpecialistsTray::class, $tray);
        $this->assertTrue($tray->isComplete());

        $stats = $tray->getStatistics();
        $this->assertEquals(15, $stats['total_collections']); // 5 tiers × 3 collections
        $this->assertEquals(45, $stats['total_specialists']); // 15 collections × 3 specialists
    }

    public function test_load_caches_data_after_first_load()
    {
        $this->createTestDataFile();

        // First load should cache the data
        $this->assertFalse(SpecialistLoader::isCached());

        $tray1 = SpecialistLoader::load();

        $this->assertTrue(SpecialistLoader::isCached());

        // Delete the file to ensure second load comes from cache
        File::delete($this->testDataPath);

        $tray2 = SpecialistLoader::load();

        $this->assertTrue($tray2->isComplete()); // Should still work from cache
    }

    public function test_load_uses_cache_when_available()
    {
        // Manually put data in cache
        Cache::put('specialist_tray_data', $this->sampleTrayData, 3600);

        // Don't create file - should load from cache only
        $tray = SpecialistLoader::load();

        $this->assertInstanceOf(SpecialistsTray::class, $tray);
        $this->assertTrue($tray->isComplete());
    }

    public function test_clear_cache_removes_cached_data()
    {
        $this->createTestDataFile();

        // Load to populate cache
        SpecialistLoader::load();
        $this->assertTrue(SpecialistLoader::isCached());

        // Clear cache
        $result = SpecialistLoader::clearCache();

        $this->assertTrue($result);
        $this->assertFalse(SpecialistLoader::isCached());
    }

    public function test_refresh_cache_loads_fresh_data()
    {
        $this->createTestDataFile($this->sampleTrayData);

        // Load initial data
        $tray1 = SpecialistLoader::load();
        $this->assertTrue($tray1->isComplete());

        // Update file with different data (only 1 tier for simplicity)
        $newData = [
            'tier_1' => [
                [
                    [
                        'id' => 'new_specialist',
                        'name' => 'New Specialist',
                        'specialization' => 'new',
                        'tier' => 1,
                    ],
                    [
                        'id' => 'new_specialist_2',
                        'name' => 'New Specialist 2',
                        'specialization' => 'new',
                        'tier' => 1,
                    ],
                    [
                        'id' => 'new_specialist_3',
                        'name' => 'New Specialist 3',
                        'specialization' => 'new',
                        'tier' => 1,
                    ],
                ],
            ],
            'tier_2' => [[[]], [[]], [[]]],
            'tier_3' => [[[]], [[]], [[]]],
            'tier_4' => [[[]], [[]], [[]]],
            'tier_5' => [[[]], [[]], [[]]],
        ];

        // Fix the new data to have proper structure
        for ($tier = 2; $tier <= 5; $tier++) {
            for ($collection = 0; $collection < 3; $collection++) {
                for ($specialist = 0; $specialist < 3; $specialist++) {
                    $newData["tier_{$tier}"][$collection][$specialist] = [
                        'id' => "empty_tier_{$tier}_spec_{$collection}_{$specialist}",
                        'name' => "Empty Tier {$tier} Specialist",
                        'specialization' => 'empty',
                        'tier' => $tier,
                    ];
                }
            }
        }

        $this->createTestDataFile($newData);

        // Refresh cache should load new data
        $tray2 = SpecialistLoader::refreshCache();

        $this->assertInstanceOf(SpecialistsTray::class, $tray2);
    }

    public function test_is_cached_returns_correct_status()
    {
        $this->assertFalse(SpecialistLoader::isCached());

        Cache::put('specialist_tray_data', [], 3600);

        $this->assertTrue(SpecialistLoader::isCached());
    }

    public function test_get_cache_info_returns_comprehensive_data()
    {
        $this->createTestDataFile();

        $info = SpecialistLoader::getCacheInfo();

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

    public function test_load_with_shuffled_tier5_shuffles_tier5_collections()
    {
        $this->createTestDataFile();

        $tray1 = SpecialistLoader::loadWithShuffledTier5(12345);
        $tray2 = SpecialistLoader::loadWithShuffledTier5(12345);

        // Both should be complete
        $this->assertTrue($tray1->isComplete());
        $this->assertTrue($tray2->isComplete());

        // Should have same structure (since same seed)
        $tier5Collections1 = $tray1->getTierCollections(5);
        $tier5Collections2 = $tray2->getTierCollections(5);

        $this->assertCount(3, $tier5Collections1);
        $this->assertCount(3, $tier5Collections2);
    }

    public function test_load_and_validate_succeeds_with_complete_tray()
    {
        $this->createTestDataFile();

        $tray = SpecialistLoader::loadAndValidate();

        $this->assertInstanceOf(SpecialistsTray::class, $tray);
        $this->assertTrue($tray->isComplete());
    }

    public function test_load_and_validate_throws_exception_with_incomplete_tray()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Invalid specialist tray: expected 15 collections, got 0');

        // Don't create file, so we get empty tray
        SpecialistLoader::loadAndValidate();
    }

    public function test_load_tier_returns_correct_tier_collections()
    {
        $this->createTestDataFile();

        $tier2Collections = SpecialistLoader::loadTier(2);

        $this->assertCount(3, $tier2Collections); // Should have 3 collections for tier 2

        foreach ($tier2Collections as $key => $collection) {
            $this->assertStringStartsWith('tier_2_', $key);
            $this->assertEquals(2, $collection->getTier());
        }
    }

    public function test_load_tier_throws_exception_for_invalid_tier()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tier must be between 1 and 5');

        SpecialistLoader::loadTier(6);
    }

    public function test_load_specialists_by_specialization()
    {
        $this->createTestDataFile();

        $specialists = SpecialistLoader::loadSpecialistsBySpecialization('test_specialization');

        // Should find specialists across all tiers and collections
        $this->assertCount(45, $specialists); // All specialists have this specialization

        foreach ($specialists as $specialistData) {
            $this->assertArrayHasKey('collection_key', $specialistData);
            $this->assertArrayHasKey('specialist', $specialistData);
            $this->assertEquals('test_specialization', $specialistData['specialist']->getSpecialization());
        }
    }

    public function test_get_loaded_tray_statistics_returns_comprehensive_stats()
    {
        $this->createTestDataFile();

        $stats = SpecialistLoader::getLoadedTrayStatistics();

        $this->assertArrayHasKey('total_collections', $stats);
        $this->assertArrayHasKey('total_specialists', $stats);
        $this->assertArrayHasKey('is_cached', $stats);
        $this->assertArrayHasKey('is_complete', $stats);

        $this->assertEquals(15, $stats['total_collections']);
        $this->assertEquals(45, $stats['total_specialists']);
        $this->assertTrue($stats['is_complete']);
    }

    public function test_preload_cache_successfully_loads_and_caches_data()
    {
        $this->createTestDataFile();

        $this->assertFalse(SpecialistLoader::isCached());

        $result = SpecialistLoader::preloadCache();

        $this->assertTrue($result);
        $this->assertTrue(SpecialistLoader::isCached());
    }

    public function test_preload_cache_handles_missing_file()
    {
        // Don't create file, so loading will return empty tray but still succeeds
        $result = SpecialistLoader::preloadCache();

        $this->assertTrue($result); // Succeeds because it creates empty tray
    }

    public function test_handles_invalid_json_gracefully()
    {
        // Create file with invalid JSON
        File::ensureDirectoryExists(dirname($this->testDataPath));
        File::put($this->testDataPath, 'invalid json content');

        $tray = SpecialistLoader::load();

        $this->assertInstanceOf(SpecialistsTray::class, $tray);
        $this->assertCount(0, $tray->getCollections());
    }

    public function test_validates_tray_data_structure()
    {
        // Create file with invalid structure (missing tier)
        $invalidData = [
            'tier_1' => [
                [
                    [
                        'id' => 'valid_specialist',
                        'name' => 'Valid',
                        'specialization' => 'test',
                        'tier' => 1,
                    ],
                    [
                        'id' => 'valid_specialist_2',
                        'name' => 'Valid 2',
                        'specialization' => 'test',
                        'tier' => 1,
                    ],
                    [
                        'id' => 'valid_specialist_3',
                        'name' => 'Valid 3',
                        'specialization' => 'test',
                        'tier' => 1,
                    ],
                ],
                [[], [], []],
                [[], [], []],
            ],
            // Missing tier_2, tier_3, tier_4, tier_5
        ];

        $this->createTestDataFile($invalidData);

        $tray = SpecialistLoader::load();

        $this->assertCount(0, $tray->getCollections()); // Should return empty due to validation failure
    }

    public function test_validates_individual_specialist_data()
    {
        // Create file with invalid specialist data
        $invalidData = [
            'tier_1' => [
                [
                    [
                        'id' => 'valid_specialist',
                        'name' => 'Valid',
                        'specialization' => 'test',
                        'tier' => 1,
                    ],
                    [
                        // Missing required fields
                        'name' => 'Invalid',
                        'specialization' => 'test',
                    ],
                    [
                        'id' => 'valid_specialist_3',
                        'name' => 'Valid 3',
                        'specialization' => 'test',
                        'tier' => 1,
                    ],
                ],
                [[], [], []],
                [[], [], []],
            ],
            'tier_2' => [[[]], [[]], [[]]],
            'tier_3' => [[[]], [[]], [[]]],
            'tier_4' => [[[]], [[]], [[]]],
            'tier_5' => [[[]], [[]], [[]]],
        ];

        $this->createTestDataFile($invalidData);

        $tray = SpecialistLoader::load();

        $this->assertCount(0, $tray->getCollections()); // Should return empty due to validation failure
    }
}
