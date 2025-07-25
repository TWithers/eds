<?php

namespace App\Missions;

use App\Models\Game;

class Goal
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $description,
        public readonly string $icon,
        public readonly array $points, // [competitive, solo]
        public readonly GoalType $type,
        public readonly array $cooperativeThresholds
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            title: $data['title'],
            description: $data['description'],
            icon: $data['icon'],
            points: $data['points'],
            type: GoalType::from($data['type']),
            cooperativeThresholds: $data['cooperative_thresholds']
        );
    }

    public function calculateScore(Game $game): int
    {
        // This would be implemented based on the specific goal type
        return match ($this->type) {
            GoalType::SONAR_PLACEMENT => $this->calculateSonarScore($game),
            GoalType::JOURNAL_PLACEMENT => $this->calculateJournalScore($game),
            GoalType::CONSERVATION_PLACEMENT => $this->calculateConservationScore($game),
        };
    }

    public function getThresholdForPlayerCount(int $playerCount): int
    {
        return $this->cooperativeThresholds[(string) $playerCount] ?? 0;
    }

    public function getCompetitivePoints(): int
    {
        return $this->points[0];
    }

    public function getSoloPoints(): int
    {
        return $this->points[1];
    }

    private function calculateSonarScore(Game $game): int
    {
        // Implementation would count sonar discs placed in the ocean
        // This is a placeholder for the actual game logic
        return 0;
    }

    private function calculateJournalScore(Game $game): int
    {
        // Implementation would count journal discs placed in the ocean
        return 0;
    }

    private function calculateConservationScore(Game $game): int
    {
        // Implementation would count conservation discs placed in the ocean
        return 0;
    }
}
