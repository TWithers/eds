<?php

namespace App\States;

use App\Attributes\PublicStateProperty;
use App\Enums\GamePhases;
use App\Enums\TurnPhases;
use App\States\Factories\GameStateFactory;
use App\States\Traits\HasPublicProperties;
use Thunk\Verbs\State;

class GameState extends State
{
    use HasPublicProperties;

    // Game Setup & Status
    #[PublicStateProperty]
    public GamePhases $game_phase = GamePhases::Creation;

    #[PublicStateProperty]
    public TurnPhases $turn_phase = TurnPhases::Preparation;

    // Game Progress
    #[PublicStateProperty]
    public int $current_round = 0;

    #[PublicStateProperty]
    public int $current_player_index = 0;

    #[PublicStateProperty]
    public ?string $current_player_id = null;

    #[PublicStateProperty]
    public array $player_ids = [];

    #[PublicStateProperty]
    public int $player_count = 0;

    #[PublicStateProperty]
    public ?int $wave_marker_position = 0;

    public array $journal_deck = [];

    #[PublicStateProperty]
    public array $active_journals = [];

    #[PublicStateProperty(transformUsing: 'getSpecialistTray')]
    public array $specialist_tray = [];

    public array $dive_token_supply = [];

    #[PublicStateProperty]
    public array $active_goals = [];

    #[PublicStateProperty]
    public array $active_setbacks = [];

    public array $goal_card_deck = [];

    public array $setback_card_deck = [];

    public array $ocean_board_decks = [];

    #[PublicStateProperty]
    public array $ocean_board_ids = [];

    #[PublicStateProperty]
    public array $drawn_items = [];

    public static function newFactory(): GameStateFactory
    {
        return new GameStateFactory;
    }

    public function drawFromDeck(string $deckName, int $count = 1): array
    {
        $deck = data_get($this, $deckName);
        if (! $deck || count($deck) < $count) {
            throw new \Exception("Not enough cards in {$deckName} to draw {$count}");
        }

        $drawn = array_splice($deck, 0, $count);

        data_set($this, $deckName, $deck);

        return $drawn;
    }

    public function getAvailableSpecialists(): array
    {
        $specialists = [];
        foreach ($this->specialist_tray as $tier => $trays) {
            foreach ($trays as $tray) {
                if (count($tray) > 0) {
                    $specialists[] = $tray[0];
                }
            }
        }

        return $specialists;
    }

    protected function getSpecialistTray(): array
    {
        $tray = $this->specialist_tray;
        for ($a = 0; $a < 3; $a++) {
            $topSpecialist = $tray[5][$a][0] ?? null;
            if ($topSpecialist) {
                foreach ($tray[5][$a] as $b => $specialist) {
                    $tray[5][$a][$b] = $topSpecialist; // Ensure we keep the original specialist structure
                }
            }
        }

        return $tray;
    }

    public function getPublicProperties(): array
    {
        // use reflection to get all public properties with attribute PublicStateProperty
        $reflection = new \ReflectionClass($this);
        $publicProperties = [];
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getAttributes(PublicStateProperty::class)) {
                $psp = $property->getAttributes(PublicStateProperty::class)[0]->newInstance();
                if ($psp->transformUsing) {
                    $transformMethod = $psp->transformUsing;
                    if (method_exists($this, $transformMethod)) {
                        $publicProperties[$property->getName()] = $this->{$transformMethod}();
                    } else {
                        throw new \Exception("Transform method {$transformMethod} does not exist in ".static::class);
                    }
                } else {
                    $publicProperties[$property->getName()] = $this->{$property->getName()};
                }
            }
        }

        return $publicProperties;
    }
}
