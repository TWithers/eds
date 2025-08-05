<?php

namespace App\Game\PlayerActions;

use App\Enums\Action;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

class AvailableAction implements Arrayable, JsonSerializable
{
    public function __construct(
        public Action $action,
        public ActionRequirement $requirement,
        public ?string $oceanBoardId = null,
        public ?array $coordinates = null,
        public ?string $specialistId = null,
        public mixed $context = null
    ) {}

    public function isOnBoard(): bool
    {
        return $this->oceanBoardId !== null;
    }

    public function isJournalAction(): bool
    {
        return $this->oceanBoardId === null && $this->context !== null;
    }

    public function getTargetDescription(): string
    {
        if ($this->isJournalAction()) {
            return 'Journal Action';
        }

        if ($this->isOnBoard()) {
            $coordText = $this->coordinates ? 
                '[' . implode(',', $this->coordinates) . ']' : 
                'Unknown';
            return "Ocean Board #{$this->oceanBoardId} at {$coordText}";
        }

        return 'Unknown Target';
    }

    public function getDiscCost(): int
    {
        return $this->requirement->requiredDiscs;
    }

    public function getResearchCost(): ?int
    {
        return $this->requirement->researchCost;
    }

    public function requiresSpecialist(): bool
    {
        return $this->requirement->requiresSpecialist();
    }

    public function getSpecialistId(): ?string
    {
        return $this->specialistId ?? $this->requirement->getRequiredSpecialistId();
    }

    public function hasRewards(): bool
    {
        if (is_object($this->context) && property_exists($this->context, 'bonus')) {
            return !empty($this->context->bonus);
        }

        if (is_array($this->context) && isset($this->context['rewards'])) {
            return !empty($this->context['rewards']);
        }

        return false;
    }

    public function getRewards(): array
    {
        if (is_object($this->context) && property_exists($this->context, 'bonus')) {
            return $this->context->bonus->toArray();
        }

        if (is_array($this->context) && isset($this->context['rewards'])) {
            return $this->context['rewards'];
        }

        return [];
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action->value,
            'requirement' => $this->requirement->toArray(),
            'ocean_board_id' => $this->oceanBoardId,
            'coordinates' => $this->coordinates,
            'specialist_id' => $this->getSpecialistId(),
            'target_description' => $this->getTargetDescription(),
            'disc_cost' => $this->getDiscCost(),
            'research_cost' => $this->getResearchCost(),
            'requires_specialist' => $this->requiresSpecialist(),
            'has_rewards' => $this->hasRewards(),
            'rewards' => $this->getRewards(),
            'context' => $this->serializeContext(),
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private function serializeContext(): mixed
    {
        if (is_object($this->context) && method_exists($this->context, 'toArray')) {
            return $this->context->toArray();
        }

        if (is_object($this->context) && method_exists($this->context, 'jsonSerialize')) {
            return $this->context->jsonSerialize();
        }

        return $this->context;
    }
}