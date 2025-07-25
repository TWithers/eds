<?php

namespace App\Game;

use Thunk\Verbs\SerializedByVerbs;
use Thunk\Verbs\Support\Normalization\NormalizeToPropertiesAndClassName;

class Specialist implements SerializedByVerbs
{
    use NormalizeToPropertiesAndClassName;

    public function __construct(
        protected string $id,
        protected string $name,
        protected string $specialization,
        protected int $tier,
        protected array $junior_actions = [],
        protected array $senior_actions = [],
        protected array $junior_benefits = [],
        protected array $senior_benefits = [],
        protected array $requirements = [],
        protected bool $is_senior = false,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSpecialization(): string
    {
        return $this->specialization;
    }

    public function getTier(): int
    {
        return $this->tier;
    }

    public function getJuniorActions(): array
    {
        return $this->junior_actions;
    }

    public function getSeniorActions(): array
    {
        return $this->senior_actions;
    }

    public function getJuniorBenefits(): array
    {
        return $this->junior_benefits;
    }

    public function getSeniorBenefits(): array
    {
        return $this->senior_benefits;
    }

    public function getRequirements(): array
    {
        return $this->requirements;
    }

    public function isSenior(): bool
    {
        return $this->is_senior;
    }

    public function isJunior(): bool
    {
        return ! $this->is_senior;
    }

    /**
     * Get the current actions available (junior or senior)
     */
    public function getAvailableActions(): array
    {
        return $this->is_senior ? $this->senior_actions : $this->junior_actions;
    }

    /**
     * Get the current benefits available (junior or senior)
     */
    public function getAvailableBenefits(): array
    {
        return $this->is_senior ? $this->senior_benefits : $this->junior_benefits;
    }

    /**
     * Promote the specialist to senior level
     */
    public function promote(): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            specialization: $this->specialization,
            tier: $this->tier,
            junior_actions: $this->junior_actions,
            senior_actions: $this->senior_actions,
            junior_benefits: $this->junior_benefits,
            senior_benefits: $this->senior_benefits,
            requirements: $this->requirements,
            is_senior: true,
        );
    }

    /**
     * Check if a player meets the requirements to recruit this specialist
     */
    public function canBeRecruitedBy(array $playerAttributes): bool
    {
        foreach ($this->requirements as $attribute => $requiredLevel) {
            $playerLevel = $playerAttributes[$attribute] ?? 0;
            if ($playerLevel < $requiredLevel) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if this specialist provides a specific action
     */
    public function hasAction(string $actionType): bool
    {
        $availableActions = $this->getAvailableActions();

        return in_array($actionType, $availableActions) ||
               isset($availableActions[$actionType]);
    }

    /**
     * Get action configuration for a specific action type
     */
    public function getActionConfig(string $actionType): array
    {
        $availableActions = $this->getAvailableActions();

        if (isset($availableActions[$actionType])) {
            return is_array($availableActions[$actionType])
                ? $availableActions[$actionType]
                : ['type' => $availableActions[$actionType]];
        }

        return [];
    }

    /**
     * Check if this specialist provides a specific benefit
     */
    public function hasBenefit(string $benefitType): bool
    {
        $availableBenefits = $this->getAvailableBenefits();

        return isset($availableBenefits[$benefitType]);
    }

    /**
     * Get benefit value for a specific benefit type
     */
    public function getBenefitValue(string $benefitType): mixed
    {
        $availableBenefits = $this->getAvailableBenefits();

        return $availableBenefits[$benefitType] ?? null;
    }

    /**
     * Create a specialist from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            specialization: $data['specialization'],
            tier: $data['tier'],
            junior_actions: $data['junior_actions'] ?? [],
            senior_actions: $data['senior_actions'] ?? [],
            junior_benefits: $data['junior_benefits'] ?? [],
            senior_benefits: $data['senior_benefits'] ?? [],
            requirements: $data['requirements'] ?? [],
            is_senior: $data['is_senior'] ?? false,
        );
    }

    /**
     * Convert to array representation
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'specialization' => $this->specialization,
            'tier' => $this->tier,
            'junior_actions' => $this->junior_actions,
            'senior_actions' => $this->senior_actions,
            'junior_benefits' => $this->junior_benefits,
            'senior_benefits' => $this->senior_benefits,
            'requirements' => $this->requirements,
            'is_senior' => $this->is_senior,
        ];
    }

    /**
     * Get a unique identifier for this specialist configuration
     */
    public function getSignature(): string
    {
        return $this->specialization.'_tier_'.$this->tier.'_'.($this->is_senior ? 'senior' : 'junior');
    }
}
