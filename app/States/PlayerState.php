<?php

namespace App\States;

use App\Enums\PlayerTurnPhases;
use App\Enums\Reward;
use App\States\Factories\PlayerStateFactory;
use App\States\Traits\HasPublicProperties;
use Thunk\Verbs\State;

class PlayerState extends State
{
    use HasPublicProperties;

    public PlayerTurnPhases $player_turn_phase = PlayerTurnPhases::Recruitment;

    // Player Attributes (Track Levels)
    public int $reputation = 0;

    public int $inspiration = 0;

    public int $coordination = 0;

    public int $ingenuity = -1;

    // Resources
    public int $research = 0;

    public int $staging_discs = 0;

    public ?string $current_dive_token_id = null;

    public array $specialists = []; // Recruited specialists

    public array $journals = [];

    // Turn State
    public bool $has_passed = false;

    public array $activation_disc_ids = [];

    public array $impact_marker_ids = [];

    public int $unused_impact_tokens = 0;

    public int $available_promotions = 0;

    public int $available_stat_points = 0;

    // Vessel Management
    public array $vessels = [];

    public ?string $vessel_to_launch = null;

    public static function newFactory(): PlayerStateFactory
    {
        return new PlayerStateFactory(static::class);
    }

    public function grantReward(Reward $reward): void
    {
        switch ($reward) {
            case Reward::Disc:
                $this->staging_discs += 1;
                break;
            case Reward::Research:
                $this->research += 1;
                if ($this->research > 10) {
                    $this->research = 10; // Cap research at 10
                }
                break;
            case Reward::Reputation:
                $this->reputation += 1;

                if ($this->reputation === 13) {
                    $this->reputation = 10; // Circles back to 10 if it exceeds 12
                }

                if ($this->reputation === 10) {
                    $this->unused_impact_tokens += 1;
                }
                break;
            case Reward::Inspiration:
                $this->inspiration += 1;

                if ($this->inspiration === 13) {
                    $this->inspiration = 10; // Circles back to 10 if it exceeds 12
                }

                if ($this->inspiration === 10) {
                    $this->unused_impact_tokens += 1;
                }
                break;
            case Reward::Coordination:
                $this->coordination += 1;

                if ($this->coordination === 13) {
                    $this->coordination = 10; // Circles back to 10 if it exceeds 12
                }

                if ($this->coordination === 10) {
                    $this->unused_impact_tokens += 1;
                }
                break;
            case Reward::Ingenuity:
                $this->ingenuity += 1;

                if (in_array($this->ingenuity, [0, 2, 8])) {
                    // find the first vessel that is not launched
                    $this->vessel_to_launch = array_key_first(
                        array_filter($this->vessels, fn ($vessel) => ! $vessel['ocean_board_id'])
                    );
                }

                if ($this->ingenuity === 13) {
                    $this->ingenuity = 10; // Circles back to 10 if it exceeds 12
                }

                if ($this->ingenuity === 10) {
                    $this->unused_impact_tokens += 1;
                }
                break;
            case Reward::Impact:
                $this->unused_impact_tokens += 1;
                break;
            case Reward::Promotion:
                $this->available_promotions += 1;
                break;
            case Reward::LowestAttributeBoost:
                $lowestAttribute = min($this->reputation, $this->inspiration, $this->coordination, $this->ingenuity);
                if ($lowestAttribute === $this->reputation) {
                    $this->reputation += 1;
                } elseif ($lowestAttribute === $this->inspiration) {
                    $this->inspiration += 1;
                } elseif ($lowestAttribute === $this->coordination) {
                    $this->coordination += 1;
                } else {
                    $this->ingenuity += 1;
                }
                break;
            case Reward::AnyAttributeBoost:
                $this->available_stat_points += 1;
                break;
            case Reward::GainResearchForDisc:
                throw new \Exception('This reward type should not flow through here.');
                break;
        }
    }

    public function getLevel(string $attribute): int
    {
        $propertyMap = [
            'recruitment' => 'reputation',
            'effort' => 'inspiration',
            'reassignment' => 'coordination',
            'technology' => 'ingenuity',
        ];

        if (! array_key_exists($attribute, $propertyMap)) {
            throw new \InvalidArgumentException("Invalid attribute: {$attribute}");
        }

        return match ($this->{$propertyMap[$attribute]}) {
            0, 1 => 1,
            2, 3 => 2,
            4, 5, 6 => 3,
            7, 8 , 9 => 4,
            default => 5,
        };
    }

    public function getRecruitmentLevel(): int
    {
        return $this->getLevel('recruitment');
    }

    public function getEffortLevel(): int
    {
        return $this->getLevel('effort');
    }

    public function getReassignmentLevel(): int
    {
        return $this->getLevel('reassignment');
    }

    public function getTechnologyLevel(): int
    {
        return $this->getLevel('technology');
    }
}
