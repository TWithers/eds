<?php

namespace App\Missions;

use App\Events\Phase2\OceanBoardDrawn;
use App\Events\Phase2\OceanBoardPlaced;
use App\Models\OceanBoard;
use App\States\GameState;
use Illuminate\Support\Collection;

class Mission
{
    public readonly OceanBoard $deploymentZone;

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $description,
        public readonly array $playerCount,
        public readonly MissionSetup $setup,
        public readonly ImpactBoard $impactBoard,
        public readonly Collection $goals,
        public readonly CooperativeGoals $cooperativeGoals,
        public readonly string $imagePath
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            description: $data['description'],
            playerCount: $data['player_count'],
            setup: MissionSetup::fromArray($data['setup']),
            impactBoard: ImpactBoard::fromArray($data['impact_board']),
            goals: collect($data['goals'])->map(fn ($goal) => Goal::fromArray($goal)),
            cooperativeGoals: CooperativeGoals::fromArray($data['cooperative_goals']),
            imagePath: $data['image_path']
        );
    }

    public function getMaxDepth(): int
    {
        return $this->setup->maxDepth;
    }

    public function getMaxColumns(): int
    {
        return $this->setup->maxColumns;
    }

    public function doSetup(string $gameId): void
    {
        foreach ($this->setup->oceanBoards as $board) {
            if ($board->id === null) {
                OceanBoardDrawn::fire(
                    game_id: $gameId,
                    depth: $board->position->zone,
                    count: 1, // Assuming we draw one board at a time
                );
                OceanBoardPlaced::commit(
                    game_id: $gameId,
                    board_id: null, // This will be set by the event
                    oceanBoardId: GameState::load($gameId)->drawn_items[0],
                    column: $board->position->column,
                    isLaunchZone: $board->isLaunchZone,
                );
            } else {
                OceanBoardPlaced::commit(game_id: $gameId, board_id: null, oceanBoardId: $board->id, column: $board->position->column, isLaunchZone: $board->isLaunchZone);
            }
        }

        $this->deploymentZone = OceanBoard::where('game_id', $gameId)
            ->where('is_mission_launch_zone', true)
            ->first();
    }
}
