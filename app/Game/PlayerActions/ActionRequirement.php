<?php

namespace App\Game\PlayerActions;

use App\Enums\Action;
use App\ValueObjects\OceanBoardFeature;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

class ActionRequirement implements Arrayable, JsonSerializable
{
    public function __construct(
        public Action $action,
        public int $requiredDiscs,
        public ?int $researchCost = null,
        public array $specialistRequirements = [],
        public array $additionalCosts = []
    ) {}

    public static function fromFeature(OceanBoardFeature $feature, array $specialist): self
    {
        $requiredDiscs = match ($feature->type) {
            Action::Travel, Action::Dive => 1,
            Action::Sonar, Action::Conserve, Action::Journal => 2,
            default => 1,
        };

        return new self(
            action: $feature->type,
            requiredDiscs: $requiredDiscs,
            researchCost: $feature->research,
            specialistRequirements: [
                'id' => $specialist['id'],
                'is_activated' => false,
                'has_action' => true,
            ],
            additionalCosts: []
        );
    }

    public static function fromJournal(array $journalAction): self
    {
        $action = Action::from($journalAction['type']);
        
        return new self(
            action: $action,
            requiredDiscs: 2,
            researchCost: null,
            specialistRequirements: [],
            additionalCosts: $journalAction['costs'] ?? []
        );
    }

    public static function forSpecialistAction(Action $action, array $specialist): self
    {
        $requiredDiscs = match ($action) {
            Action::Travel, Action::Dive => 1,
            Action::Sonar, Action::Conserve, Action::Journal => 2,
            default => 1,
        };

        return new self(
            action: $action,
            requiredDiscs: $requiredDiscs,
            researchCost: null,
            specialistRequirements: [
                'id' => $specialist['id'],
                'is_activated' => false,
                'has_action' => true,
            ],
            additionalCosts: []
        );
    }

    public function canAfford(int $availableDiscs, int $availableResearch = 0): bool
    {
        if ($availableDiscs < $this->requiredDiscs) {
            return false;
        }

        if ($this->researchCost && $availableResearch < $this->researchCost) {
            return false;
        }

        return true;
    }

    public function requiresSpecialist(): bool
    {
        return !empty($this->specialistRequirements);
    }

    public function getRequiredSpecialistId(): ?string
    {
        return $this->specialistRequirements['id'] ?? null;
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action->value,
            'required_discs' => $this->requiredDiscs,
            'research_cost' => $this->researchCost,
            'specialist_requirements' => $this->specialistRequirements,
            'additional_costs' => $this->additionalCosts,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}