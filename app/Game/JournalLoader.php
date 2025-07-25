<?php

namespace App\Game;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class JournalLoader
{
    /**
     * Cache key for journal data
     */
    private const CACHE_KEY = 'journal_collection_data';

    /**
     * Cache TTL in seconds (24 hours)
     */
    private const CACHE_TTL = 86400;

    /**
     * Path to the regular journals data file
     */
    private const DATA_FILE_PATH = 'data/journals.json';

    /**
     * Load all journals (regular + anchor if available)
     */
    public static function load(): JournalCollection
    {
        // Try to load from cache first
        $cachedData = Cache::get(self::CACHE_KEY);

        if ($cachedData !== null) {
            Log::debug('JournalLoader: Loading journals from cache');

            return JournalCollection::fromJournalData($cachedData);
        }

        Log::debug('JournalLoader: Cache miss, loading from files');

        // Load regular journals
        $allJournals = self::loadJournals();

        // Cache the combined data
        Cache::put(self::CACHE_KEY, $allJournals, self::CACHE_TTL);

        return JournalCollection::fromJournalData($allJournals);
    }

    /**
     * Load journals with shuffled order
     */
    public static function loadWithShuffle(?int $seed = null): JournalCollection
    {
        return self::load()->shuffle($seed);
    }

    /**
     * Load and validate that we have complete journal collection
     */
    public static function loadAndValidate(): JournalCollection
    {
        $collection = self::load();

        if (! $collection->isComplete()) {
            $stats = $collection->getStatistics();
            throw new \RuntimeException(
                'Invalid journal collection: expected '.JournalCollection::EXPECTED_STARTER_COUNT.' starters and '.
                JournalCollection::EXPECTED_REGULAR_COUNT." regulars, got {$stats['starters']} starters and {$stats['regulars']} regulars"
            );
        }

        return $collection;
    }

    /**
     * Load journals by research cost
     */
    public static function loadByResearchCost(int $cost): JournalCollection
    {
        return self::load()->byResearchCost($cost);
    }

    /**
     * Load journals by symbol requirement
     */
    public static function loadBySymbol(string $symbolType): JournalCollection
    {
        return self::load()->requireingSymbol($symbolType);
    }

    /**
     * Load journals with specific actions
     */
    public static function loadWithAction(string $actionType): JournalCollection
    {
        return self::load()->withAction($actionType);
    }

    /**
     * Check if journal data is cached
     */
    public static function isCached(): bool
    {
        return Cache::has(self::CACHE_KEY);
    }

    /**
     * Clear journal data from cache
     */
    public static function clearCache(): bool
    {
        $cleared = Cache::forget(self::CACHE_KEY);

        Log::debug('JournalLoader: Cache cleared', ['cleared' => $cleared]);

        return $cleared;
    }

    /**
     * Refresh cache with fresh data from files
     */
    public static function refreshCache(): JournalCollection
    {
        self::clearCache();

        return self::load();
    }

    /**
     * Get cache information
     */
    public static function getCacheInfo(): array
    {
        $regularFilePath = resource_path(self::DATA_FILE_PATH);

        return [
            'is_cached' => self::isCached(),
            'cache_key' => self::CACHE_KEY,
            'cache_ttl' => self::CACHE_TTL,
            'regular_file_path' => $regularFilePath,
            'regular_file_exists' => File::exists($regularFilePath),
            'regular_file_modified' => File::exists($regularFilePath) ? File::lastModified($regularFilePath) : null,
        ];
    }

    /**
     * Get loaded journal statistics
     */
    public static function getLoadedJournalStatistics(): array
    {
        $collection = self::load();
        $stats = $collection->getStatistics();

        return array_merge($stats, [
            'is_cached' => self::isCached(),
            'is_complete' => $collection->isComplete(),
        ]);
    }

    /**
     * Preload and cache journal data
     */
    public static function preloadCache(): bool
    {
        try {
            self::load();

            return true;
        } catch (\Exception $e) {
            Log::error('JournalLoader: Failed to preload cache', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Load regular journals from file
     */
    private static function loadJournals(): array
    {
        $filePath = resource_path(self::DATA_FILE_PATH);

        if (! File::exists($filePath)) {
            Log::warning('JournalLoader: Journals file not found', ['path' => $filePath]);

            return [];
        }

        try {
            $content = File::get($filePath);
            $data = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('JournalLoader: Invalid JSON in journals file', [
                    'path' => $filePath,
                    'error' => json_last_error_msg(),
                ]);

                return [];
            }

            // Validate and filter journal data
            return array_filter($data, fn ($journal) => self::validateJournalData($journal));

        } catch (\Exception $e) {
            Log::error('JournalLoader: Failed to load journals', [
                'path' => $filePath,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Validate individual journal data structure
     */
    private static function validateJournalData(array $journal): bool
    {
        $requiredFields = ['id', 'title', 'research_cost'];

        foreach ($requiredFields as $field) {
            if (! isset($journal[$field])) {
                Log::warning('JournalLoader: Journal missing required field', [
                    'journal_id' => $journal['id'] ?? 'unknown',
                    'missing_field' => $field,
                ]);

                return false;
            }
        }

        // Validate data types
        if (! is_int($journal['id']) || ! is_string($journal['title']) || ! is_int($journal['research_cost'])) {
            Log::warning('JournalLoader: Journal has invalid data types', [
                'journal_id' => $journal['id'] ?? 'unknown',
            ]);

            return false;
        }

        // Validate research cost is non-negative
        if ($journal['research_cost'] < 0) {
            Log::warning('JournalLoader: Journal has negative research cost', [
                'journal_id' => $journal['id'],
                'research_cost' => $journal['research_cost'],
            ]);

            return false;
        }

        return true;
    }
}
