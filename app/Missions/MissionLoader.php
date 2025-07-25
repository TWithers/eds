<?php

namespace App\Missions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class MissionLoader
{
    private static ?Collection $missions = null;

    public static function loadMissions(): Collection
    {
        if (self::$missions === null) {
            $jsonPath = resource_path('data/missions.json');
            $jsonData = File::get($jsonPath);
            $missionsData = json_decode($jsonData, true);

            self::$missions = collect($missionsData)->map(function ($missionData) {
                return Mission::fromArray($missionData);
            });
        }

        return self::$missions;
    }

    public static function getMissionById(int $id): ?Mission
    {
        return self::loadMissions()->first(fn ($mission) => $mission->id === $id);
    }

    public static function getMissionsForPlayerCount(int $playerCount): Collection
    {
        return self::loadMissions()->filter(fn ($mission) => $mission->supportsPlayerCount($playerCount));
    }

    public static function clearCache(): void
    {
        self::$missions = null;
    }

    public static function validateMission(Mission $mission): array
    {
        $errors = [];

        // Validate player count
        if (empty($mission->playerCount)) {
            $errors[] = "Mission {$mission->id} has no supported player counts";
        }

        // Validate impact board
        if ($mission->impactBoard->hexes->isEmpty()) {
            $errors[] = "Mission {$mission->id} has no impact board hexes";
        }

        // Validate starter hexes exist
        if ($mission->impactBoard->getStarterHexes()->isEmpty()) {
            $errors[] = "Mission {$mission->id} has no starter hexes";
        }

        // Validate goals
        if ($mission->goals->isEmpty()) {
            $errors[] = "Mission {$mission->id} has no goals";
        }

        // Validate ocean boards setup
        if ($mission->setup->oceanBoards->isEmpty()) {
            $errors[] = "Mission {$mission->id} has no ocean boards in setup";
        }

        return $errors;
    }
}
