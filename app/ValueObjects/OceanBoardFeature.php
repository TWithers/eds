<?php

namespace App\ValueObjects;

use App\Enums\Action;
use App\Enums\JournalType;
use App\Enums\Reward;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use JsonSerializable;

class OceanBoardFeature implements Arrayable, JsonSerializable
{
    public int $id;

    public Action $type;

    public array $coordinates;

    public ?int $research;

    public ?JournalType $journalType;

    public Collection $bonus;

    public Collection $sonarDraw;

    public ?int $diveTokens;

    /**
     * Create a new OceanBoardFeature instance.
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'];
        $this->type = Action::from($data['type']);
        $this->coordinates = $data['coordinates'];
        $this->research = $data['research'] ?? null;
        $this->journalType = ($data['journal_type'] ?? null) ? JournalType::from($data['journal_type']) : null;
        $this->bonus = collect($data['bonus'] ?? [])->map(fn ($item) => Reward::from($item));
        $this->sonarDraw = collect($data['sonar_draw'] ?? []);
        $this->diveTokens = $data['dive_tokens'] ?? null;
    }

    /**
     * Get the instance as an array.
     *
     * @return array{id: int, type: string, coordinates: array, research: int, journal_type: ?string, bonus: array, sonar_draw: ?array, dive_tokens: ?array}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'coordinates' => $this->coordinates,
            'research' => $this->research,
            'journal_type' => $this->journalType,
            'bonus' => $this->bonus,
            'sonar_draw' => $this->sonarDraw,
            'dive_tokens' => $this->diveTokens,
        ];
    }

    /**
     * Specify the data which should be serialized to JSON.
     *
     * @return array{id: int, type: string, coordinates: array, research: int, journal_type: ?string, bonus: array, sonar_draw: ?array, dive_tokens: ?array}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
