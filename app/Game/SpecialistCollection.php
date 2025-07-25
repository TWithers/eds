<?php

namespace App\Game;

use Illuminate\Support\Collection;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Thunk\Verbs\SerializedByVerbs;

class SpecialistCollection extends Collection implements SerializedByVerbs
{
    /**
     * Expected number of specialists in a standard collection (3)
     */
    public const EXPECTED_COLLECTION_SIZE = 3;

    /**
     * Create a new SpecialistCollection from specialist data
     */
    public static function fromSpecialistData(array $specialistData): self
    {
        $specialists = array_map(
            fn (array $data) => Specialist::fromArray($data),
            $specialistData
        );

        return new self($specialists);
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
     * Get specialists by tier
     */
    public function byTier(int $tier): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->getTier() === $tier);
    }

    /**
     * Get specialists by specialization
     */
    public function bySpecialization(string $specialization): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->getSpecialization() === $specialization);
    }

    /**
     * Get only junior specialists
     */
    public function juniors(): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->isJunior());
    }

    /**
     * Get only senior specialists
     */
    public function seniors(): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->isSenior());
    }

    /**
     * Get specialists that can be recruited by a player with given attributes
     */
    public function recruitableBy(array $playerAttributes): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->canBeRecruitedBy($playerAttributes));
    }

    /**
     * Get specialists that provide a specific action
     */
    public function withAction(string $actionType): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->hasAction($actionType));
    }

    /**
     * Get specialists that provide a specific benefit
     */
    public function withBenefit(string $benefitType): self
    {
        return $this->filter(fn (Specialist $specialist) => $specialist->hasBenefit($benefitType));
    }

    /**
     * Promote all specialists in the collection to senior level
     */
    public function promoteAll(): self
    {
        return $this->map(fn (Specialist $specialist) => $specialist->promote());
    }

    /**
     * Get the top specialist from the collection
     * Used for recruitment mechanics where only the top specialist is available
     */
    public function getTopSpecialist(): ?Specialist
    {
        return $this->first();
    }

    /**
     * Remove the top specialist and return the remaining collection
     * Used when a specialist is recruited
     */
    public function afterRecruitingTop(): self
    {
        return $this->skip(1);
    }

    /**
     * Get statistics about the collection
     */
    public function getStatistics(): array
    {
        return [
            'total_specialists' => $this->count(),
            'juniors' => $this->juniors()->count(),
            'seniors' => $this->seniors()->count(),
            'by_tier' => $this->groupBy(fn (Specialist $specialist) => $specialist->getTier())
                ->map(fn ($group) => $group->count())
                ->toArray(),
            'by_specialization' => $this->groupBy(fn (Specialist $specialist) => $specialist->getSpecialization())
                ->map(fn ($group) => $group->count())
                ->toArray(),
            'specializations' => $this->map(fn (Specialist $specialist) => $specialist->getSpecialization())->unique()->values()->toArray(),
        ];
    }

    /**
     * Check if this is a complete collection (3 specialists)
     */
    public function isComplete(): bool
    {
        return $this->count() === self::EXPECTED_COLLECTION_SIZE;
    }

    /**
     * Check if all specialists in the collection are the same tier
     */
    public function isSameTier(): bool
    {
        if ($this->isEmpty()) {
            return true;
        }

        $firstTier = $this->first()->getTier();

        return $this->every(fn (Specialist $specialist) => $specialist->getTier() === $firstTier);
    }

    /**
     * Get the tier of the collection (assumes all specialists are same tier)
     */
    public function getTier(): ?int
    {
        if ($this->isEmpty()) {
            return null;
        }

        return $this->first()->getTier();
    }

    /**
     * Get all unique specializations in the collection
     */
    public function getSpecializations(): array
    {
        return $this->map(fn (Specialist $specialist) => $specialist->getSpecialization())
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Get all available actions from all specialists in the collection
     */
    public function getAllAvailableActions(): array
    {
        $actions = [];

        foreach ($this as $specialist) {
            $actions = array_merge($actions, $specialist->getAvailableActions());
        }

        return array_unique($actions);
    }

    /**
     * Get all available benefits from all specialists in the collection
     */
    public function getAllAvailableBenefits(): array
    {
        $benefits = [];

        foreach ($this as $specialist) {
            $benefits = array_merge($benefits, $specialist->getAvailableBenefits());
        }

        return $benefits;
    }

    /**
     * Laravel Verbs serialization support
     */
    public static function deserializeForVerbs(mixed $data, DenormalizerInterface $denormalizer): static
    {
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        // Convert array data back to Specialist objects
        return static::make($data)
            ->map(fn ($specialistData) => is_array($specialistData) ? Specialist::fromArray($specialistData) : $specialistData);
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
        return $this->map(fn (Specialist $specialist) => $specialist->toArray())->toArray();
    }

    /**
     * Create a debug-friendly representation
     */
    public function toDebugArray(): array
    {
        return [
            'count' => $this->count(),
            'tier' => $this->getTier(),
            'specializations' => $this->getSpecializations(),
            'is_complete' => $this->isComplete(),
            'specialists' => $this->map(fn (Specialist $specialist) => [
                'id' => $specialist->getId(),
                'name' => $specialist->getName(),
                'specialization' => $specialist->getSpecialization(),
                'tier' => $specialist->getTier(),
                'is_senior' => $specialist->isSenior(),
            ])->toArray(),
        ];
    }
}
