<?php

namespace App\Missions;

class ImpactHex
{
    public function __construct(
        public readonly string $coordinates,
        public readonly HexType $type,
        public readonly int $points,
        public readonly string $color,
        public readonly array $rewards,
        public readonly PixelCoordinates $pixelCoordinates,
        public readonly QRCoordinates $qrCoordinates,
        public readonly bool $isStarter
    ) {}

    public static function fromArray(string $coordinates, array $data): self
    {
        return new self(
            coordinates: $coordinates,
            type: HexType::from($data['type']),
            points: $data['points'],
            color: $data['color'],
            rewards: $data['rewards'],
            pixelCoordinates: PixelCoordinates::fromArray($data['coordinates']),
            qrCoordinates: QRCoordinates::fromArray($data['qr']),
            isStarter: $data['isStarter'] ?? false
        );
    }

    public function canPlaceMarker(): bool
    {
        // Entry hexes can always accept markers, others may have placement rules
        return $this->type === HexType::ENTRY || ! empty($this->rewards);
    }

    public function getRewardValue(): int
    {
        // Different rewards might have different values
        return match (true) {
            in_array('disc', $this->rewards) => 2,
            in_array('research', $this->rewards) => 1,
            in_array('reputation', $this->rewards) => 1,
            in_array('inspiration', $this->rewards) => 1,
            in_array('coordination', $this->rewards) => 1,
            in_array('ingenuity', $this->rewards) => 1,
            default => 0
        };
    }

    public function hasReward(string $reward): bool
    {
        return in_array($reward, $this->rewards);
    }

    public function isSpecialHex(): bool
    {
        return $this->type === HexType::SPECIAL;
    }

    public function isEntryPoint(): bool
    {
        return $this->type === HexType::ENTRY;
    }
}
