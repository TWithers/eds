<?php

namespace App\Game;

use Thunk\Verbs\SerializedByVerbs;
use Thunk\Verbs\Support\Normalization\NormalizeToPropertiesAndClassName;

class DiveToken implements SerializedByVerbs
{
    use NormalizeToPropertiesAndClassName;

    public function __construct(
        protected string $id,
        protected int $research,
        protected ?string $option_type = null,
        protected mixed $option_value = null,
    ) {}

    public function getId(): string
    {
        return $this->id;
    }

    public function getResearch(): int
    {
        return $this->research;
    }

    public function getOptionType(): ?string
    {
        return $this->option_type;
    }

    public function getOptionValue(): mixed
    {
        return $this->option_value;
    }

    public function hasOption(): bool
    {
        return $this->option_type !== null;
    }

    /**
     * Check if this token provides a specific type of bonus
     */
    public function providesBonus(string $type): bool
    {
        return $this->option_type === $type;
    }

    /**
     * Get the bonus value for a specific type
     */
    public function getBonusValue(string $type): mixed
    {
        return $this->providesBonus($type) ? $this->option_value : null;
    }

    /**
     * Create a dive token from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            research: $data['research'],
            option_type: $data['option_type'] ?? null,
            option_value: $data['option_value'] ?? null,
        );
    }

    /**
     * Convert to array representation
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'research' => $this->research,
            'option_type' => $this->option_type,
            'option_value' => $this->option_value,
        ];
    }
}
