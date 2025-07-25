<?php

namespace App\Missions;

use Illuminate\Support\Collection;

class ImpactBoard
{
    public function __construct(
        public readonly int $rotation,
        public readonly Collection $hexes
    ) {}

    public static function fromArray(array $data): self
    {
        $hexes = collect($data['hexes'])->map(function ($hexData, $coordinates) {
            return ImpactHex::fromArray($coordinates, $hexData);
        });

        return new self(
            rotation: $data['rotation'],
            hexes: $hexes
        );
    }

    public function getHexByCoordinates(string $coordinates): ?ImpactHex
    {
        return $this->hexes->first(fn ($hex) => $hex->coordinates === $coordinates);
    }

    public function getStarterHexes(): Collection
    {
        return $this->hexes->filter(fn ($hex) => $hex->isStarter);
    }

    public function getHexesByType(HexType $type): Collection
    {
        return $this->hexes->filter(fn ($hex) => $hex->type === $type);
    }

    public function calculateTotalPoints(): int
    {
        return $this->hexes->sum('points');
    }

    public function getHexesByReward(string $reward): Collection
    {
        return $this->hexes->filter(fn ($hex) => in_array($reward, $hex->rewards));
    }

    public function getAdjacentHexes(ImpactHex $hex): Collection
    {
        // Calculate adjacent hexes based on hexagonal grid coordinates
        $adjacentCoords = $this->calculateAdjacentCoordinates($hex->qrCoordinates);

        return $this->hexes->filter(function ($otherHex) use ($adjacentCoords) {
            return $adjacentCoords->contains(function ($coord) use ($otherHex) {
                return $coord->q === $otherHex->qrCoordinates->q &&
                       $coord->r === $otherHex->qrCoordinates->r;
            });
        });
    }

    private function calculateAdjacentCoordinates(QRCoordinates $qr): Collection
    {
        // Hexagonal grid adjacent offsets
        $offsets = [
            [1, 0], [1, -1], [0, -1], [-1, 0], [-1, 1], [0, 1],
        ];

        return collect($offsets)->map(function ($offset) use ($qr) {
            return new QRCoordinates($qr->q + $offset[0], $qr->r + $offset[1]);
        });
    }
}
