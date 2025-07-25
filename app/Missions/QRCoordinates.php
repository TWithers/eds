<?php

namespace App\Missions;

class QRCoordinates
{
    public function __construct(
        public readonly int $q,
        public readonly int $r
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            q: $data['q'],
            r: $data['r']
        );
    }

    public function distanceTo(QRCoordinates $other): int
    {
        return (abs($this->q - $other->q) + abs($this->q + $this->r - $other->q - $other->r) + abs($this->r - $other->r)) / 2;
    }

    public function toString(): string
    {
        return "({$this->q}, {$this->r})";
    }

    public function equals(QRCoordinates $other): bool
    {
        return $this->q === $other->q && $this->r === $other->r;
    }
}
