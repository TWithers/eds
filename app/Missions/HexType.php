<?php

namespace App\Missions;

enum HexType: string
{
    case ENTRY = 'entry';
    case STANDARD = 'standard';
    case SPECIAL = 'special';

    public function isPlayable(): bool
    {
        return match ($this) {
            self::ENTRY, self::STANDARD => true,
            self::SPECIAL => false,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::ENTRY => 'Entry point for placing markers',
            self::STANDARD => 'Standard hex for gameplay',
            self::SPECIAL => 'Special hex with unique rules',
        };
    }
}
