<?php

namespace App\Console\Commands;

use App\Models\Game;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeAllGames extends Command
{
    protected $signature = 'game:purge-all {--force : Skip confirmation prompt}';

    protected $description = 'Purge all games and related data from database including Verbs event sourcing tables';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->warn('This will permanently delete ALL games and related data!');
            $this->warn('This includes:');
            $this->warn('- All games, game players, and vessels');
            $this->warn('- All Verbs event sourcing data (events, snapshots, states)');
            
            if (! $this->confirm('Are you sure you want to continue?')) {
                $this->info('Operation cancelled.');
                return self::SUCCESS;
            }
        }

        $this->info('Starting purge operation...');

        // Get counts before deletion
        $gameCount = Game::count();
        $eventCount = DB::table('verb_events')->count();
        $snapshotCount = DB::table('verb_snapshots')->count();  
        $stateEventCount = DB::table('verb_state_events')->count();

        $this->info("Found {$gameCount} games to delete");
        $this->info("Found {$eventCount} events, {$snapshotCount} snapshots, {$stateEventCount} state events in Verbs tables");

        // Delete all games (should cascade to game_players and vessels)
        $this->comment('Deleting games (cascading to players and vessels)...');
        Game::query()->delete();

        // Purge all Verbs tables
        $this->comment('Purging Verbs event sourcing tables...');
        DB::table('verb_events')->delete();
        DB::table('verb_snapshots')->delete();
        DB::table('verb_state_events')->delete();

        $this->comment("Purged {$gameCount} games and all related data.");
        $this->comment("Purged {$eventCount} events, {$snapshotCount} snapshots, {$stateEventCount} state events.");
        
        return self::SUCCESS;
    }
}
