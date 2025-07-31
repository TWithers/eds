<?php

namespace App\Missions;

class OceanBoardSetup
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly BoardPosition $position,
        public readonly int $zone,
        public readonly bool $isRandom,
        public readonly bool $isLaunchZone = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            position: BoardPosition::fromArray($data['position']),
            zone: $data['zone'],
            isRandom: $data['is_random'],
            isLaunchZone: $data['is_launch_zone'] ?? false
        );
    }

    public function isLaunchZone(): bool
    {
        return $this->name === 'The Sea Star';
    }

    public function requiresRandomSelection(): bool
    {
        return $this->isRandom && $this->id === null;
    }
}
