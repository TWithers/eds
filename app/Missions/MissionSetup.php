<?php

namespace App\Missions;

use Illuminate\Support\Collection;

class MissionSetup
{
    public function __construct(
        public readonly Collection $oceanBoards,
        public readonly array $specialRules,
        public readonly int $maxDepth,
        public readonly int $maxColumns
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            oceanBoards: collect($data['ocean_boards'])->map(fn ($board) => OceanBoardSetup::fromArray($board)),
            specialRules: $data['special_rules'],
            maxDepth: $data['max_depth'],
            maxColumns: $data['max_columns']
        );
    }

    public function getRandomBoards(): Collection
    {
        return $this->oceanBoards->filter(fn ($board) => $board->isRandom);
    }

    public function getFixedBoards(): Collection
    {
        return $this->oceanBoards->filter(fn ($board) => ! $board->isRandom);
    }

    public function getBoardsInZone(int $zone): Collection
    {
        return $this->oceanBoards->filter(fn ($board) => $board->zone === $zone);
    }
}
