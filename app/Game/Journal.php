<?php

namespace App\Game;

use Thunk\Verbs\SerializedByVerbs;
use Thunk\Verbs\Support\Normalization\NormalizeToPropertiesAndClassName;

class Journal implements SerializedByVerbs
{
    use NormalizeToPropertiesAndClassName;

    public function __construct(
        protected int $id,
        protected string $title,
        protected int $research_cost,
        protected array $symbol_types = [],
        protected array $immediate_rewards = [],
        protected int $end_game_points = 0,
        protected array $journal_actions = [],
        protected string $image_path = '',
        protected bool $is_starter = false,
        protected bool $is_anchor = false,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getResearchCost(): int
    {
        return $this->research_cost;
    }

    public function getSymbolTypes(): array
    {
        return $this->symbol_types;
    }

    public function getImmediateRewards(): array
    {
        return $this->immediate_rewards;
    }

    public function getEndGamePoints(): int
    {
        return $this->end_game_points;
    }

    public function getJournalActions(): array
    {
        return $this->journal_actions;
    }

    public function getImagePath(): string
    {
        return $this->image_path;
    }

    public function isStarter(): bool
    {
        return $this->is_starter;
    }

    public function isAnchor(): bool
    {
        return $this->is_anchor;
    }

    public function isRegular(): bool
    {
        return ! $this->is_starter && ! $this->is_anchor;
    }

    /**
     * Get the player rewards from immediate rewards
     */
    public function getPlayerRewards(): array
    {
        return $this->immediate_rewards['player'] ?? [];
    }

    /**
     * Get the other players rewards from immediate rewards
     */
    public function getOtherPlayersRewards(): array
    {
        return $this->immediate_rewards['others'] ?? [];
    }

    /**
     * Check if this journal provides specific actions
     */
    public function hasAction(string $actionType): bool
    {
        return in_array($actionType, $this->journal_actions);
    }

    /**
     * Get count of a specific action type
     */
    public function getActionCount(string $actionType): int
    {
        return count(array_filter($this->journal_actions, fn ($action) => $action === $actionType));
    }

    /**
     * Check if journal requires specific symbol types
     */
    public function requiresSymbol(string $symbolType): bool
    {
        return in_array($symbolType, $this->symbol_types);
    }

    /**
     * Check if player can publish this journal based on their symbols
     */
    public function canBePublishedWith(array $playerSymbols): bool
    {
        foreach ($this->symbol_types as $requiredSymbol) {
            $playerCount = $playerSymbols[$requiredSymbol] ?? 0;
            $requiredCount = count(array_filter($this->symbol_types, fn ($symbol) => $symbol === $requiredSymbol));

            if ($playerCount < $requiredCount) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get total value score for this journal (points + actions + rewards)
     */
    public function getTotalValue(): int
    {
        $value = $this->end_game_points;
        $value += count($this->journal_actions) * 2; // Actions are valuable
        $value += count($this->getPlayerRewards()); // Immediate rewards add value

        return $value;
    }

    /**
     * Get the journal type as a string
     */
    public function getType(): string
    {
        if ($this->is_starter) {
            return 'starter';
        }

        if ($this->is_anchor) {
            return 'anchor';
        }

        return 'regular';
    }

    /**
     * Check if this is a high-value journal (3+ end game points or multiple actions)
     */
    public function isHighValue(): bool
    {
        return $this->end_game_points >= 3 || count($this->journal_actions) >= 2;
    }

    /**
     * Check if this journal has any ongoing benefits (actions)
     */
    public function hasOngoingBenefits(): bool
    {
        return ! empty($this->journal_actions);
    }

    /**
     * Get unique symbol types required (removes duplicates)
     */
    public function getUniqueSymbolTypes(): array
    {
        return array_unique($this->symbol_types);
    }

    /**
     * Get symbol requirements with counts
     */
    public function getSymbolRequirements(): array
    {
        $requirements = [];

        foreach ($this->symbol_types as $symbol) {
            $requirements[$symbol] = ($requirements[$symbol] ?? 0) + 1;
        }

        return $requirements;
    }

    /**
     * Create a journal from array data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            title: $data['title'],
            research_cost: $data['research_cost'],
            symbol_types: $data['symbol_types'] ?? [],
            immediate_rewards: $data['immediate_rewards'] ?? [],
            end_game_points: $data['end_game_points'] ?? 0,
            journal_actions: $data['journal_actions'] ?? [],
            image_path: $data['image_path'] ?? '',
            is_starter: $data['is_starter'] ?? false,
            is_anchor: $data['is_anchor'] ?? false,
        );
    }

    /**
     * Convert to array representation
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'research_cost' => $this->research_cost,
            'symbol_types' => $this->symbol_types,
            'immediate_rewards' => $this->immediate_rewards,
            'end_game_points' => $this->end_game_points,
            'journal_actions' => $this->journal_actions,
            'image_path' => $this->image_path,
            'is_starter' => $this->is_starter,
            'is_anchor' => $this->is_anchor,
        ];
    }

    /**
     * Get a unique identifier for this journal
     */
    public function getSignature(): string
    {
        return $this->getType().'_journal_'.$this->id;
    }
}
