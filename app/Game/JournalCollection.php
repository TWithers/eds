<?php

namespace App\Game;

use Illuminate\Support\Collection;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Thunk\Verbs\SerializedByVerbs;

class JournalCollection extends Collection implements SerializedByVerbs
{
    /**
     * Expected number of regular journals in a complete collection
     */
    public const EXPECTED_REGULAR_COUNT = 32;

    /**
     * Expected number of starter journals
     */
    public const EXPECTED_STARTER_COUNT = 8;

    /**
     * Total expected journal count
     */
    public const EXPECTED_TOTAL_COUNT = 40;

    /**
     * Create a new JournalCollection from journal data
     */
    public static function fromJournalData(array $journalData): self
    {
        $journals = array_map(
            fn (array $data) => Journal::fromArray($data),
            $journalData
        );

        return new self($journals);
    }

    /**
     * Shuffle the collection and return a new shuffled instance
     */
    public function shuffle(?int $seed = null): self
    {
        $items = $this->all();

        if ($seed !== null) {
            mt_srand($seed);
        }

        shuffle($items);

        return new self($items);
    }

    /**
     * Get only starter journals
     */
    public function starters(): self
    {
        return $this->filter(fn (Journal $journal) => $journal->isStarter());
    }

    /**
     * Get only regular journals (non-starter, non-anchor)
     */
    public function regulars(): self
    {
        return $this->filter(fn (Journal $journal) => $journal->isRegular());
    }

    /**
     * Get journals by research cost
     */
    public function byResearchCost(int $cost): self
    {
        return $this->filter(fn (Journal $journal) => $journal->getResearchCost() === $cost);
    }

    /**
     * Get journals within a research cost range
     */
    public function byResearchCostRange(int $minCost, int $maxCost): self
    {
        return $this->filter(function (Journal $journal) use ($minCost, $maxCost) {
            $cost = $journal->getResearchCost();

            return $cost >= $minCost && $cost <= $maxCost;
        });
    }

    /**
     * Get journals that require a specific symbol type
     */
    public function requiresSymbol(string $symbolType): self
    {
        return $this->filter(fn (Journal $journal) => $journal->requiresSymbol($symbolType));
    }

    /**
     * Get journals with specific action types
     */
    public function withAction(string $actionType): self
    {
        return $this->filter(fn (Journal $journal) => $journal->hasAction($actionType));
    }

    /**
     * Get journals that have ongoing benefits (actions)
     */
    public function withOngoingBenefits(): self
    {
        return $this->filter(fn (Journal $journal) => $journal->hasOngoingBenefits());
    }

    /**
     * Get high-value journals (3+ points or multiple actions)
     */
    public function highValue(): self
    {
        return $this->filter(fn (Journal $journal) => $journal->isHighValue());
    }

    /**
     * Get journals that can be published with given player symbols
     */
    public function publishableWith(array $playerSymbols): self
    {
        return $this->filter(fn (Journal $journal) => $journal->canBePublishedWith($playerSymbols));
    }

    /**
     * Get journals with end game points
     */
    public function withEndGamePoints(): self
    {
        return $this->filter(fn (Journal $journal) => $journal->getEndGamePoints() > 0);
    }

    /**
     * Get journals that cost 0 research (free journals)
     */
    public function free(): self
    {
        return $this->byResearchCost(0);
    }

    /**
     * Get affordable journals based on player's research points
     */
    public function affordableWith(int $researchPoints): self
    {
        return $this->filter(fn (Journal $journal) => $journal->getResearchCost() <= $researchPoints);
    }

    /**
     * Sort journals by research cost (ascending)
     */
    public function sortByResearchCost(): self
    {
        return $this->sortBy(fn (Journal $journal) => $journal->getResearchCost());
    }

    /**
     * Sort journals by total value (descending)
     */
    public function sortByValue(): self
    {
        return $this->sortByDesc(fn (Journal $journal) => $journal->getTotalValue());
    }

    /**
     * Sort journals by end game points (descending)
     */
    public function sortByEndGamePoints(): self
    {
        return $this->sortByDesc(fn (Journal $journal) => $journal->getEndGamePoints());
    }

    /**
     * Get statistics about the collection
     */
    public function getStatistics(): array
    {
        return [
            'total_journals' => $this->count(),
            'starters' => $this->starters()->count(),
            'regulars' => $this->regulars()->count(),
            'with_actions' => $this->withOngoingBenefits()->count(),
            'high_value' => $this->highValue()->count(),
            'free_journals' => $this->free()->count(),
            'by_research_cost' => $this->groupBy(fn (Journal $journal) => $journal->getResearchCost())
                ->map(fn ($group) => $group->count())
                ->toArray(),
            'by_end_game_points' => $this->groupBy(fn (Journal $journal) => $journal->getEndGamePoints())
                ->map(fn ($group) => $group->count())
                ->toArray(),
            'symbol_types' => $this->flatMap(fn (Journal $journal) => $journal->getUniqueSymbolTypes())
                ->unique()
                ->values()
                ->toArray(),
            'action_types' => $this->flatMap(fn (Journal $journal) => $journal->getJournalActions())
                ->unique()
                ->values()
                ->toArray(),
        ];
    }

    /**
     * Check if this is a complete collection (has expected counts)
     */
    public function isComplete(): bool
    {
        $stats = $this->getStatistics();

        return $stats['starters'] >= self::EXPECTED_STARTER_COUNT &&
               $stats['regulars'] >= self::EXPECTED_REGULAR_COUNT;
    }

    /**
     * Get a random journal from the collection
     */
    public function randomJournal(?int $seed = null): ?Journal
    {
        if ($this->isEmpty()) {
            return null;
        }

        if ($seed !== null) {
            mt_srand($seed);
        }

        return $this->random();
    }

    /**
     * Get multiple random journals from the collection
     */
    public function randomJournals(int $count, ?int $seed = null): self
    {
        if ($seed !== null) {
            mt_srand($seed);
        }

        return $this->random($count);
    }

    /**
     * Draw journals (remove them from collection) and return drawn journals
     */
    public function draw(int $count): self
    {
        if ($count <= 0 || $this->isEmpty()) {
            return new self([]);
        }

        $actualCount = min($count, $this->count());
        $drawn = $this->take($actualCount);

        // Remove drawn journals from original collection
        $drawnIds = $drawn->map(function ($journal) {
            return $journal instanceof Journal ? $journal->getId() : null;
        })->filter()->toArray();

        $remaining = $this->reject(function ($journal) use ($drawnIds) {
            return $journal instanceof Journal && in_array($journal->getId(), $drawnIds);
        });

        // Replace current collection with remaining journals
        $this->items = $remaining->values()->toArray();

        return new self($drawn->toArray());
    }

    /**
     * Get recommended journals for a player based on their resources and symbols
     */
    public function recommendedFor(int $researchPoints, array $playerSymbols, int $maxRecommendations = 5): self
    {
        return $this->affordableWith($researchPoints)
            ->publishableWith($playerSymbols)
            ->sortByValue()
            ->take($maxRecommendations);
    }

    /**
     * Laravel Verbs serialization support
     */
    public static function deserializeForVerbs(mixed $data, DenormalizerInterface $denormalizer): static
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        // Convert array data back to Journal objects
        return static::make($data)
            ->map(fn ($journalData) => is_array($journalData) ? Journal::fromArray($journalData) : $journalData);
    }

    /**
     * Laravel Verbs serialization support
     */
    public function serializeForVerbs(NormalizerInterface $normalizer): string|array
    {
        // Return simple array representation to avoid recursion
        return $this->toArray();
    }

    /**
     * Convert collection to array for storage/debugging
     */
    public function toArray(): array
    {
        return $this->map(function ($journal) {
            return $journal instanceof Journal ? $journal->toArray() : $journal;
        })->toArray();
    }

    /**
     * Create a debug-friendly representation
     */
    public function toDebugArray(): array
    {
        return [
            'count' => $this->count(),
            'starters' => $this->starters()->count(),
            'anchors' => $this->anchors()->count(),
            'regulars' => $this->regulars()->count(),
            'is_complete' => $this->isComplete(),
            'journals' => $this->map(function ($journal) {
                if ($journal instanceof Journal) {
                    return [
                        'id' => $journal->getId(),
                        'title' => $journal->getTitle(),
                        'research_cost' => $journal->getResearchCost(),
                        'type' => $journal->getType(),
                        'end_game_points' => $journal->getEndGamePoints(),
                        'actions_count' => count($journal->getJournalActions()),
                        'symbols_count' => count($journal->getSymbolTypes()),
                    ];
                }

                return $journal;
            })->toArray(),
        ];
    }
}
