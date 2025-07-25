<?php

namespace App\Missions;

class CooperativeGoals
{
    public function __construct(
        public readonly array $impactBoard,
        public readonly string $description
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            impactBoard: $data['impact_board'],
            description: $data['description']
        );
    }

    public function getThresholdForPlayerCount(int $playerCount): int
    {
        return $this->impactBoard[(string) $playerCount] ?? 0;
    }

    public function getAllThresholds(): array
    {
        return $this->impactBoard;
    }

    public function getMaxThreshold(): int
    {
        return max($this->impactBoard);
    }

    public function getMinThreshold(): int
    {
        return min($this->impactBoard);
    }
}
