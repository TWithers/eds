<?php

namespace App\Game;

use Illuminate\Support\Collection;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Thunk\Verbs\SerializedByVerbs;

class DiveTokenCollection extends Collection implements SerializedByVerbs
{
    /**
     * Expected total tokens in a full deck (36 tokens)
     */
    public const EXPECTED_TOKEN_COUNT = 36;

    /**
     * Create a new DiveTokenCollection from token data
     * Expands tokens based on their 'count' property to create the full deck
     */
    public static function fromTokenData(array $tokenData): self
    {
        $tokens = [];

        foreach ($tokenData as $tokenInfo) {
            $count = $tokenInfo['count'] ?? 1;

            // Create multiple instances based on count
            for ($i = 0; $i < $count; $i++) {
                $tokens[] = DiveToken::fromArray([
                    'id' => $tokenInfo['id'].'_'.($i + 1),
                    'research' => $tokenInfo['research'],
                    'option_type' => $tokenInfo['option_type'] ?? null,
                    'option_value' => $tokenInfo['option_value'] ?? null,
                ]);
            }
        }

        return new self($tokens);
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
     * Draw a specific number of tokens from the collection
     * Returns a new collection with the drawn tokens
     */
    public function draw(int $count): self
    {
        return $this->take($count);
    }

    /**
     * Remove drawn tokens from the collection
     * Returns a new collection without the first N tokens
     */
    public function afterDrawing(int $count): self
    {
        return $this->skip($count);
    }

    /**
     * Get tokens by research value
     */
    public function byResearchValue(int $research): self
    {
        return $this->filter(fn (DiveToken $token) => $token->getResearch() === $research);
    }

    /**
     * Get tokens that have specific option types
     */
    public function withOptionType(string $optionType): self
    {
        return $this->filter(fn (DiveToken $token) => $token->getOptionType() === $optionType);
    }

    /**
     * Get tokens that have any option (bonus)
     */
    public function withOptions(): self
    {
        return $this->filter(fn (DiveToken $token) => $token->hasOption());
    }

    /**
     * Get tokens with only research value (no options)
     */
    public function researchOnly(): self
    {
        return $this->filter(fn (DiveToken $token) => ! $token->hasOption());
    }

    /**
     * Get total research value of all tokens in collection
     */
    public function totalResearch(): int
    {
        return $this->sum(fn (DiveToken $token) => $token->getResearch());
    }

    /**
     * Get statistics about the collection
     */
    public function getStatistics(): array
    {
        return [
            'total_tokens' => $this->count(),
            'total_research' => $this->totalResearch(),
            'with_options' => $this->withOptions()->count(),
            'research_only' => $this->researchOnly()->count(),
            'by_research_value' => $this->groupBy(fn (DiveToken $token) => $token->getResearch())
                ->map(fn ($group) => $group->count())
                ->toArray(),
            'by_option_type' => $this->withOptions()
                ->groupBy(fn (DiveToken $token) => $token->getOptionType())
                ->map(fn ($group) => $group->count())
                ->toArray(),
        ];
    }

    /**
     * Validate that the collection has the expected number of tokens
     */
    public function isComplete(): bool
    {
        return $this->count() === self::EXPECTED_TOKEN_COUNT;
    }

    /**
     * Laravel Verbs serialization support
     */
    public static function deserializeForVerbs(mixed $data, DenormalizerInterface $denormalizer): static
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        // Convert array data back to DiveToken objects
        return static::make($data)
            ->map(fn ($tokenData) => is_array($tokenData) ? DiveToken::fromArray($tokenData) : $tokenData);
    }

    /**
     * Laravel Verbs serialization support
     */
    public function serializeForVerbs(NormalizerInterface $normalizer): string|array
    {
        // For now, return simple array representation to avoid recursion
        return $this->toArray();
    }

    /**
     * Convert collection to array for storage/debugging
     */
    public function toArray(): array
    {
        return $this->map(fn (DiveToken $token) => $token->toArray())->toArray();
    }
}
