<?php

namespace App\Missions;

use Illuminate\Support\Collection;

class Mission
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $description,
        public readonly array $playerCount,
        public readonly MissionSetup $setup,
        public readonly ImpactBoard $impactBoard,
        public readonly Collection $goals,
        public readonly CooperativeGoals $cooperativeGoals,
        public readonly string $imagePath
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            description: $data['description'],
            playerCount: $data['player_count'],
            setup: MissionSetup::fromArray($data['setup']),
            impactBoard: ImpactBoard::fromArray($data['impact_board']),
            goals: collect($data['goals'])->map(fn ($goal) => Goal::fromArray($goal)),
            cooperativeGoals: CooperativeGoals::fromArray($data['cooperative_goals']),
            imagePath: $data['image_path']
        );
    }

    public function supportsPlayerCount(int $playerCount): bool
    {
        return in_array($playerCount, $this->playerCount);
    }

    public function getMaxDepth(): int
    {
        return $this->setup->maxDepth;
    }

    public function getMaxColumns(): int
    {
        return $this->setup->maxColumns;
    }
}
