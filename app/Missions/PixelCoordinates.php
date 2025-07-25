<?php

namespace App\Missions;

class PixelCoordinates
{
    public function __construct(
        public readonly int $x,
        public readonly int $y
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            x: $data['x'],
            y: $data['y']
        );
    }

    public function distanceTo(PixelCoordinates $other): float
    {
        return sqrt(pow($this->x - $other->x, 2) + pow($this->y - $other->y, 2));
    }

    public function toString(): string
    {
        return "({$this->x}, {$this->y})";
    }
}
