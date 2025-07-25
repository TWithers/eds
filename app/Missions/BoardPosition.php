<?php

namespace App\Missions;

class BoardPosition
{
    public function __construct(
        public readonly string $column,
        public readonly int $zone
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            column: $data['column'],
            zone: $data['zone']
        );
    }

    public function toString(): string
    {
        return "{$this->column}{$this->zone}";
    }

    public function isAdjacentTo(BoardPosition $other): bool
    {
        // Adjacent if same zone and consecutive columns, or same column and consecutive zones
        return ($this->zone === $other->zone && abs(ord($this->column) - ord($other->column)) === 1) ||
               ($this->column === $other->column && abs($this->zone - $other->zone) === 1);
    }
}
