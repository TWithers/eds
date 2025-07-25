<?php

namespace App\Game;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SpecialistLoader
{
    /**
     * Cache key for specialist tray data
     */
    private const CACHE_KEY = 'specialist_tray_data';

    /**
     * Cache TTL in seconds (24 hours)
     */
    private const CACHE_TTL = 86400;

    /**
     * Path to the specialist tray JSON file
     */
    private const DATA_FILE_PATH = 'data/specialist-tray.json';

    /**
     * Load specialist tray and return a SpecialistsTray
     * Uses cache when available, falls back to file system
     */
    public static function load(): SpecialistsTray
    {
        $trayData = self::getTrayData();

        if (empty($trayData)) {
            Log::warning('No specialist tray data loaded, returning empty tray');

            return new SpecialistsTray([]);
        }

        return SpecialistsTray::fromTrayData($trayData);
    }

    /**
     * Load specialist tray from cache or file system
     */
    private static function getTrayData(): array
    {
        // Try to get from cache first
        $cachedData = Cache::get(self::CACHE_KEY);

        if ($cachedData !== null) {
            Log::debug('Loaded specialist tray from cache');

            return $cachedData;
        }

        // Load from file system
        $fileData = self::loadFromFile();

        if (! empty($fileData)) {
            // Cache the data for future use
            Cache::put(self::CACHE_KEY, $fileData, self::CACHE_TTL);
            Log::debug('Loaded specialist tray from file and cached');
        }

        return $fileData;
    }

    /**
     * Load specialist tray data from JSON file
     */
    private static function loadFromFile(): array
    {
        $filePath = resource_path(self::DATA_FILE_PATH);

        if (! file_exists($filePath)) {
            Log::warning("Specialist tray file not found: {$filePath}");

            return [];
        }

        $jsonContent = file_get_contents($filePath);

        if ($jsonContent === false) {
            Log::error("Failed to read specialist tray file: {$filePath}");

            return [];
        }

        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid JSON in specialist tray file: '.json_last_error_msg());

            return [];
        }

        // Validate the data structure
        if (! self::validateTrayData($data)) {
            Log::error('Invalid specialist tray data structure in file');

            return [];
        }

        return $data;
    }

    /**
     * Validate the structure of loaded tray data
     */
    private static function validateTrayData(mixed $data): bool
    {
        if (! is_array($data)) {
            return false;
        }

        $expectedTiers = ['tier_1', 'tier_2', 'tier_3', 'tier_4', 'tier_5'];

        foreach ($expectedTiers as $tierKey) {
            if (! isset($data[$tierKey]) || ! is_array($data[$tierKey])) {
                return false;
            }

            // Each tier should have 3 collections
            if (count($data[$tierKey]) !== SpecialistsTray::COLLECTIONS_PER_TIER) {
                return false;
            }

            // Validate each collection in the tier
            foreach ($data[$tierKey] as $collection) {
                if (! is_array($collection)) {
                    return false;
                }

                // Each collection should have 3 specialists
                if (count($collection) !== SpecialistCollection::EXPECTED_COLLECTION_SIZE) {
                    return false;
                }

                // Validate each specialist
                foreach ($collection as $specialist) {
                    if (! self::validateSpecialistData($specialist)) {
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * Validate individual specialist data
     */
    private static function validateSpecialistData(mixed $specialist): bool
    {
        if (! is_array($specialist)) {
            return false;
        }

        // Check required fields
        $requiredFields = ['id', 'name', 'specialization', 'tier'];

        foreach ($requiredFields as $field) {
            if (! isset($specialist[$field])) {
                return false;
            }
        }

        // Validate data types
        if (! is_string($specialist['id']) ||
            ! is_string($specialist['name']) ||
            ! is_string($specialist['specialization']) ||
            ! is_int($specialist['tier'])) {
            return false;
        }

        // Validate tier range
        if ($specialist['tier'] < 1 || $specialist['tier'] > 5) {
            return false;
        }

        // Validate optional array fields
        $optionalArrayFields = ['junior_actions', 'senior_actions', 'junior_benefits', 'senior_benefits', 'requirements'];

        foreach ($optionalArrayFields as $field) {
            if (isset($specialist[$field]) && ! is_array($specialist[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Clear the cached specialist tray data
     * Useful for testing or when data file is updated
     */
    public static function clearCache(): bool
    {
        $result = Cache::forget(self::CACHE_KEY);
        Log::info('Specialist tray cache cleared');

        return $result;
    }

    /**
     * Refresh the cache by loading fresh data from file
     */
    public static function refreshCache(): SpecialistsTray
    {
        self::clearCache();

        return self::load();
    }

    /**
     * Check if specialist tray data is cached
     */
    public static function isCached(): bool
    {
        return Cache::has(self::CACHE_KEY);
    }

    /**
     * Get cache information for debugging
     */
    public static function getCacheInfo(): array
    {
        return [
            'is_cached' => self::isCached(),
            'cache_key' => self::CACHE_KEY,
            'cache_ttl' => self::CACHE_TTL,
            'data_file_path' => resource_path(self::DATA_FILE_PATH),
            'file_exists' => file_exists(resource_path(self::DATA_FILE_PATH)),
            'file_modified' => file_exists(resource_path(self::DATA_FILE_PATH))
                ? filemtime(resource_path(self::DATA_FILE_PATH))
                : null,
        ];
    }

    /**
     * Create a specialist tray with all tier 5 collections shuffled
     * Convenience method for game setup
     */
    public static function loadWithShuffledTier5(?int $seed = null): SpecialistsTray
    {
        $tray = self::load();
        $tray->shuffleAllTier5Collections($seed);

        return $tray;
    }

    /**
     * Load specialist tray and validate it's complete
     * Throws exception if the expected structure is not present
     */
    public static function loadAndValidate(): SpecialistsTray
    {
        $tray = self::load();

        if (! $tray->isComplete()) {
            $stats = $tray->getStatistics();

            throw new \RuntimeException(
                'Invalid specialist tray: expected '.SpecialistsTray::EXPECTED_COLLECTIONS_COUNT.' collections, got '.$stats['total_collections']
            );
        }

        return $tray;
    }

    /**
     * Load a specific tier's collections
     */
    public static function loadTier(int $tier): array
    {
        if ($tier < 1 || $tier > 5) {
            throw new \InvalidArgumentException('Tier must be between 1 and 5');
        }

        $tray = self::load();

        return $tray->getTierCollections($tier);
    }

    /**
     * Get all specialists of a specific specialization across all tiers
     */
    public static function loadSpecialistsBySpecialization(string $specialization): array
    {
        $tray = self::load();
        $specialists = [];

        foreach ($tray->getCollections() as $key => $collection) {
            $specialistsInCollection = $collection->bySpecialization($specialization);

            foreach ($specialistsInCollection as $specialist) {
                $specialists[] = [
                    'collection_key' => $key,
                    'specialist' => $specialist,
                ];
            }
        }

        return $specialists;
    }

    /**
     * Get summary statistics about the loaded specialist tray
     */
    public static function getLoadedTrayStatistics(): array
    {
        $tray = self::load();

        return array_merge(
            $tray->getStatistics(),
            [
                'is_cached' => self::isCached(),
                'is_complete' => $tray->isComplete(),
            ]
        );
    }

    /**
     * Preload and cache specialist tray data
     * Useful for warming up cache during application startup
     */
    public static function preloadCache(): bool
    {
        try {
            self::load();

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to preload specialist tray cache: '.$e->getMessage());

            return false;
        }
    }
}
