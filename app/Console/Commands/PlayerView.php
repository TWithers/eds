<?php

namespace App\Console\Commands;

use App\Models\DefaultSpecialist;
use App\Models\GamePlayer;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\table;

class PlayerView extends Command
{
    protected $signature = 'player:view {player_id : The player ID to view}';

    protected $description = 'View comprehensive player state and manage player actions';

    public function handle(): int
    {
        $playerId = $this->argument('player_id');

        try {
            $playerState = PlayerState::load($playerId);
            $gamePlayer = GamePlayer::with('game', 'user')->findOrFail($playerId);
        } catch (\Exception $e) {
            $this->error("Player {$playerId} not found or state unavailable.");

            return self::FAILURE;
        }

        info("🧑‍🚀 {$gamePlayer->user->name} - Expedition Status");
        info("🌊 Mission: {$gamePlayer->game->mission->getMission()->name}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $this->displayPlayerStats($playerState);
        $this->displaySpecialists($playerState);
        $this->displayJournals($playerState);
        $this->displayVessels($playerState);

        // Action menu
        info('🎯 Available actions:');
        $action = select(
            label: 'What would you like to do?',
            options: [
                'recruit' => '🧑‍🔬 Recruit a specialist',
                'effort' => '⚡ Award effort (staging discs)',
                'reassign' => '🔄 Reassign specialists',
                'end_preparation' => '⏭️ End preparation phase',
                'view_only' => '👀 Just viewing (no action)',
            ],
            hint: 'Choose an action to perform for this player'
        );

        return match ($action) {
            'recruit' => $this->callRecruitSpecialist($gamePlayer),
            'effort' => $this->callAwardEffort($playerId),
            'reassign' => $this->callReassignSpecialists($playerId),
            'end_preparation' => $this->callEndPreparation($gamePlayer),
            'view_only' => self::SUCCESS,
            default => self::SUCCESS,
        };
    }

    private function displayPlayerStats(PlayerState $playerState): void
    {
        info('📊 Player Statistics');
        table(['Attribute', 'Level', 'Derived Stats'], [
            ['Reputation', $playerState->reputation, "Recruitment Level: {$playerState->getRecruitmentLevel()}"],
            ['Inspiration', $playerState->inspiration, "Effort Level: {$playerState->getEffortLevel()}"],
            ['Coordination', $playerState->coordination, "Reassignment Level: {$playerState->getReassignmentLevel()}"],
            ['Ingenuity', $playerState->ingenuity, "Technology Level: {$playerState->getTechnologyLevel()}"],
        ]);

        info('🎒 Resources & State');
        table(['Resource', 'Count'], [
            ['Research', $playerState->research],
            ['Staging Discs', $playerState->staging_discs],
            ['Unused Impact Tokens', $playerState->unused_impact_tokens],
            ['Available Promotions', $playerState->available_promotions],
            ['Available Stat Points', $playerState->available_stat_points],
            ['Player Turn Phase', ucfirst($playerState->player_turn_phase->value)],
        ]);
    }

    private function displaySpecialists(PlayerState $playerState): void
    {
        info('🧑‍🔬 Expedition Specialists');

        if (empty($playerState->specialists)) {
            info('   No specialists recruited yet');

            return;
        }

        $specialistData = [];
        foreach ($playerState->specialists as $specialist) {
            $defaultSpecialist = DefaultSpecialist::find($specialist['specialist_id']);

            $status = [];
            if ($specialist['promoted']) {
                $status[] = 'Promoted';
            }
            if ($specialist['activated']) {
                $status[] = 'Activated';
            }
            $statusText = implode(', ', $status) ?: 'Junior';

            $specialistData[] = [
                substr($specialist['id'], 0, 8).'...',
                $defaultSpecialist ? $defaultSpecialist->name : 'Unknown',
                $defaultSpecialist ? $defaultSpecialist->reputation_requirement : 'N/A',
                $statusText,
            ];
        }

        table(['ID', 'Name', 'Level Req', 'Status'], $specialistData);
    }

    private function displayJournals(PlayerState $playerState): void
    {
        info('📖 Expedition Journals');

        if (empty($playerState->journals)) {
            info('   No journals collected yet');

            return;
        }

        $journalData = [];
        foreach ($playerState->journals as $journal) {
            $journalData[] = [
                $journal['id'] ?? 'Unknown',
                $journal['name'] ?? 'Unknown Journal',
                $journal['description'] ?? 'No description',
            ];
        }

        table(['ID', 'Name', 'Description'], $journalData);
    }

    private function displayVessels(PlayerState $playerState): void
    {
        info('🚢 Expedition Fleet');

        if (empty($playerState->vessels)) {
            info('   No vessels assigned yet');

            return;
        }

        $vesselData = [];
        foreach ($playerState->vessels as $vesselId => $vessel) {
            $location = $vessel['ocean_board_id']
                ? "Ocean Board {$vessel['ocean_board_id']}"
                : 'Launch zone (not deployed)';

            $vesselData[] = [
                substr($vesselId, 0, 8).'...',
                $location,
                $vessel['ocean_board_id'] ? 'Deployed' : 'Ready to launch',
            ];
        }

        table(['Vessel ID', 'Location', 'Status'], $vesselData);
    }

    private function callRecruitSpecialist(GamePlayer $gamePlayer): int
    {
        info("🧑‍🔬 Launching specialist recruitment for {$gamePlayer->user->name}...");

        return $this->call('specialist:select', [
            'game_id' => $gamePlayer->game->id,
            'player_id' => $gamePlayer->id,
        ]);
    }

    private function callAwardEffort(string $playerId): int
    {
        info('⚡ Awarding effort to player...');

        return $this->call('player:award-effort', [
            'player_id' => $playerId,
        ]);
    }

    private function callReassignSpecialists(string $playerId): int
    {
        info('🔄 Starting specialist reassignment...');

        return $this->call('player:reassign-specialists', [
            'player_id' => $playerId,
        ]);
    }

    private function callEndPreparation(GamePlayer $gamePlayer): int
    {
        info("⏭️ Ending preparation phase for {$gamePlayer->user->name}...");

        return $this->call('player:end-preparation', [
            'game_id' => $gamePlayer->game->id,
        ]);
    }
}
