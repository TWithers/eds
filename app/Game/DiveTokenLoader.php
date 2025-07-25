<?php

namespace App\Game;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DiveTokenLoader
{
    /**
     * Cache key for dive token data
     */
    private const CACHE_KEY = 'dive_tokens_data';

    /**
     * Cache TTL in seconds (24 hours)
     */
    private const CACHE_TTL = 86400;

    /**
     * Path to the dive tokens JSON file
     */
    private const DATA_FILE_PATH = 'data/dive-tokens.json';

    /**
     * Load dive tokens and return a DiveTokenCollection
     * Uses cache when available, falls back to file system
     */
    public static function load(): DiveTokenCollection
    {
        $tokenData = self::getTokenData();

        if (empty($tokenData)) {
            Log::warning('No dive token data loaded, returning empty collection');

            return new DiveTokenCollection([]);
        }

        return DiveTokenCollection::fromTokenData($tokenData);
    }

    /**
     * Load dive tokens from cache or file system
     */
    private static function getTokenData(): array
    {
        // Try to get from cache first
        $cachedData = Cache::get(self::CACHE_KEY);

        if ($cachedData !== null) {
            Log::debug('Loaded dive tokens from cache');

            return $cachedData;
        }

        // Load from file system
        $fileData = self::loadFromFile();

        if (! empty($fileData)) {
            // Cache the data for future use
            Cache::put(self::CACHE_KEY, $fileData, self::CACHE_TTL);
            Log::debug('Loaded dive tokens from file and cached');
        }

        return $fileData;
    }

    /**
     * Load dive token data from JSON file
     */
    private static function loadFromFile(): array
    {
        $filePath = resource_path(self::DATA_FILE_PATH);

        if (! file_exists($filePath)) {
            Log::warning("Dive tokens file not found: {$filePath}");

            return [];
        }

        $jsonContent = file_get_contents($filePath);

        if ($jsonContent === false) {
            Log::error("Failed to read dive tokens file: {$filePath}");

            return [];
        }

        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::error('Invalid JSON in dive tokens file: '.json_last_error_msg());

            return [];
        }

        // Validate the data structure
        if (! self::validateTokenData($data)) {
            Log::error('Invalid dive token data structure in file');

            return [];
        }

        return $data;
    }

    /**
     * Validate the structure of loaded token data
     */
    private static function validateTokenData(mixed $data): bool
    {
        if (! is_array($data)) {
            return false;
        }

        foreach ($data as $token) {
            if (! is_array($token)) {
                return false;
            }

            // Check required fields
            if (! isset($token['id']) || ! isset($token['research']) || ! isset($token['count'])) {
                return false;
            }

            // Validate data types
            if (! is_string($token['id']) || ! is_int($token['research']) || ! is_int($token['count'])) {
                return false;
            }

            // Validate ranges
            if ($token['research'] < 0 || $token['count'] < 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Clear the cached dive token data
     * Useful for testing or when data file is updated
     */
    public static function clearCache(): bool
    {
        $result = Cache::forget(self::CACHE_KEY);
        Log::info('Dive tokens cache cleared');

        return $result;
    }

    /**
     * Refresh the cache by loading fresh data from file
     */
    public static function refreshCache(): DiveTokenCollection
    {
        self::clearCache();

        return self::load();
    }

    /**
     * Check if dive token data is cached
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
     * Create a shuffled collection of dive tokens
     * Convenience method for game setup
     */
    public static function loadShuffled(?int $seed = null): DiveTokenCollection
    {
        return self::load()->shuffle($seed);
    }

    /**
     * Load dive tokens and validate the collection is complete
     * Throws exception if the expected number of tokens is not present
     */
    public static function loadAndValidate(): DiveTokenCollection
    {
        $collection = self::load();

        if (! $collection->isComplete()) {
            throw new \RuntimeException(
                'Invalid dive token collection: expected '.DiveTokenCollection::EXPECTED_TOKEN_COUNT." tokens, got {$collection->count()}"
            );
        }

        return $collection;
    }
}
