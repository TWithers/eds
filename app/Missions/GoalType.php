<?php

namespace App\Missions;

enum GoalType: string
{
    case SONAR_PLACEMENT = 'sonar_placement';
    case JOURNAL_PLACEMENT = 'journal_placement';
    case CONSERVATION_PLACEMENT = 'conservation_placement';

    public function getIcon(): string
    {
        return match ($this) {
            self::SONAR_PLACEMENT => 'sonar',
            self::JOURNAL_PLACEMENT => 'journal',
            self::CONSERVATION_PLACEMENT => 'conserve',
        };
    }

    public function getDiscType(): string
    {
        return match ($this) {
            self::SONAR_PLACEMENT => 'sonar',
            self::JOURNAL_PLACEMENT => 'journal',
            self::CONSERVATION_PLACEMENT => 'conservation',
        };
    }
}
