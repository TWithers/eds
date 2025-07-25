<?php

namespace App\Game;

use Illuminate\Support\Collection;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Thunk\Verbs\SerializedByVerbs;

class SpecialistsTray implements SerializedByVerbs
{
    /**
     * Expected number of specialist collections in a tray (15)
     */
    public const EXPECTED_COLLECTIONS_COUNT = 15;

    /**
     * Number of tiers (1-5)
     */
    public const TIER_COUNT = 5;

    /**
     * Collections per tier (3 per tier = 15 total)
     */
    public const COLLECTIONS_PER_TIER = 3;

    protected array $collections = [];

    public function __construct(array $collections = [])
    {
        $this->collections = $collections;
    }

    /**
     * Create a SpecialistsTray from specialist tray data
     * Expected format: ['tier_1' => [...], 'tier_2' => [...], etc.]
     */
    public static function fromTrayData(array $trayData): self
    {
        $collections = [];

        foreach ($trayData as $tierKey => $tierCollections) {
            if (! is_array($tierCollections)) {
                continue;
            }

            $tier = (int) str_replace('tier_', '', $tierKey);

            foreach ($tierCollections as $index => $collectionData) {
                $collectionKey = "tier_{$tier}_collection_".($index + 1);
                $collections[$collectionKey] = SpecialistCollection::fromSpecialistData($collectionData);
            }
        }

        $tray = new self($collections);

        // Automatically shuffle all tier 5 collections
        $tray->shuffleAllTier5Collections();

        return $tray;
    }

    /**
     * Get all collections
     */
    public function getCollections(): array
    {
        return $this->collections;
    }

    /**
     * Get collections for a specific tier
     */
    public function getTierCollections(int $tier): array
    {
        $tierCollections = [];

        foreach ($this->collections as $key => $collection) {
            if (str_starts_with($key, "tier_{$tier}_")) {
                $tierCollections[$key] = $collection;
            }
        }

        return $tierCollections;
    }

    /**
     * Get a specific collection by key
     */
    public function getCollection(string $key): ?SpecialistCollection
    {
        return $this->collections[$key] ?? null;
    }

    /**
     * Get a specific tier collection by tier and index (1-3)
     */
    public function getTierCollection(int $tier, int $index): ?SpecialistCollection
    {
        $key = "tier_{$tier}_collection_{$index}";

        return $this->getCollection($key);
    }

    /**
     * Get the top specialist from a specific collection
     */
    public function getTopSpecialist(string $collectionKey): ?Specialist
    {
        $collection = $this->getCollection($collectionKey);

        return $collection?->getTopSpecialist();
    }

    /**
     * Recruit the top specialist from a specific collection
     * Returns the recruited specialist and updates the collection
     */
    public function recruitTopSpecialist(string $collectionKey): ?Specialist
    {
        $collection = $this->getCollection($collectionKey);

        if (! $collection || $collection->isEmpty()) {
            return null;
        }

        $specialist = $collection->getTopSpecialist();
        $this->collections[$collectionKey] = $collection->afterRecruitingTop();

        return $specialist;
    }

    /**
     * Recruit a specialist from a specific tier and collection index
     */
    public function recruitFromTierCollection(int $tier, int $index): ?Specialist
    {
        $key = "tier_{$tier}_collection_{$index}";

        return $this->recruitTopSpecialist($key);
    }

    /**
     * Shuffle all tier 5 collections
     */
    public function shuffleAllTier5Collections(?int $seed = null): void
    {
        $tier5Collections = $this->getTierCollections(5);

        foreach ($tier5Collections as $key => $collection) {
            $this->collections[$key] = $collection->shuffle($seed);
        }
    }

    /**
     * Shuffle a specific collection
     */
    public function shuffleCollection(string $collectionKey, ?int $seed = null): void
    {
        $collection = $this->getCollection($collectionKey);

        if ($collection) {
            $this->collections[$collectionKey] = $collection->shuffle($seed);
        }
    }

    /**
     * Get all available specialists that can be recruited by a player
     */
    public function getRecruitableSpecialists(array $playerAttributes): Collection
    {
        $recruitableSpecialists = collect();

        foreach ($this->collections as $key => $collection) {
            $topSpecialist = $collection->getTopSpecialist();

            if ($topSpecialist && $topSpecialist->canBeRecruitedBy($playerAttributes)) {
                $recruitableSpecialists->push([
                    'collection_key' => $key,
                    'specialist' => $topSpecialist,
                ]);
            }
        }

        return $recruitableSpecialists;
    }

    /**
     * Get specialists by specialization across all collections
     */
    public function getSpecialistsBySpecialization(string $specialization): Collection
    {
        $specialists = collect();

        foreach ($this->collections as $key => $collection) {
            $topSpecialist = $collection->getTopSpecialist();

            if ($topSpecialist && $topSpecialist->getSpecialization() === $specialization) {
                $specialists->push([
                    'collection_key' => $key,
                    'specialist' => $topSpecialist,
                ]);
            }
        }

        return $specialists;
    }

    /**
     * Get specialists by tier across all collections (only top specialists)
     */
    public function getTopSpecialistsByTier(int $tier): Collection
    {
        $specialists = collect();
        $tierCollections = $this->getTierCollections($tier);

        foreach ($tierCollections as $key => $collection) {
            $topSpecialist = $collection->getTopSpecialist();

            if ($topSpecialist) {
                $specialists->push([
                    'collection_key' => $key,
                    'specialist' => $topSpecialist,
                ]);
            }
        }

        return $specialists;
    }

    /**
     * Check if all collections are properly set up
     */
    public function isComplete(): bool
    {
        if (count($this->collections) !== self::EXPECTED_COLLECTIONS_COUNT) {
            return false;
        }

        // Check that we have the expected number of collections per tier
        for ($tier = 1; $tier <= self::TIER_COUNT; $tier++) {
            $tierCollections = $this->getTierCollections($tier);

            if (count($tierCollections) !== self::COLLECTIONS_PER_TIER) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get statistics about the tray
     */
    public function getStatistics(): array
    {
        $stats = [
            'total_collections' => count($this->collections),
            'collections_per_tier' => [],
            'specialists_per_tier' => [],
            'total_specialists' => 0,
            'empty_collections' => 0,
        ];

        for ($tier = 1; $tier <= self::TIER_COUNT; $tier++) {
            $tierCollections = $this->getTierCollections($tier);
            $stats['collections_per_tier'][$tier] = count($tierCollections);

            $tierSpecialistCount = 0;

            foreach ($tierCollections as $collection) {
                $tierSpecialistCount += $collection->count();

                if ($collection->isEmpty()) {
                    $stats['empty_collections']++;
                }
            }

            $stats['specialists_per_tier'][$tier] = $tierSpecialistCount;
            $stats['total_specialists'] += $tierSpecialistCount;
        }

        return $stats;
    }

    /**
     * Get all collection keys
     */
    public function getCollectionKeys(): array
    {
        return array_keys($this->collections);
    }

    /**
     * Check if a collection exists and is not empty
     */
    public function hasAvailableSpecialists(string $collectionKey): bool
    {
        $collection = $this->getCollection($collectionKey);

        return $collection && ! $collection->isEmpty();
    }

    /**
     * Get a debug-friendly representation of the tray
     */
    public function toDebugArray(): array
    {
        $debug = [
            'is_complete' => $this->isComplete(),
            'statistics' => $this->getStatistics(),
            'collections' => [],
        ];

        foreach ($this->collections as $key => $collection) {
            $debug['collections'][$key] = $collection->toDebugArray();
        }

        return $debug;
    }

    /**
     * Laravel Verbs serialization support
     */
    public static function deserializeForVerbs(mixed $data, DenormalizerInterface $denormalizer): static
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        $collections = [];

        foreach ($data['collections'] ?? [] as $key => $collectionData) {
            $collections[$key] = SpecialistCollection::deserializeForVerbs($collectionData, $denormalizer);
        }

        return new self($collections);
    }

    /**
     * Laravel Verbs serialization support
     */
    public function serializeForVerbs(NormalizerInterface $normalizer): string|array
    {
        $serializedCollections = [];

        foreach ($this->collections as $key => $collection) {
            $serializedCollections[$key] = $collection->serializeForVerbs($normalizer);
        }

        return [
            'collections' => $serializedCollections,
        ];
    }

    /**
     * Convert to array representation
     */
    public function toArray(): array
    {
        $arrayCollections = [];

        foreach ($this->collections as $key => $collection) {
            $arrayCollections[$key] = $collection->toArray();
        }

        return [
            'collections' => $arrayCollections,
        ];
    }
}
