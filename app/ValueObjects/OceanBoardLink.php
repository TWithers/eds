<?php

namespace App\ValueObjects;

use App\Enums\Reward;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use JsonSerializable;

class OceanBoardLink implements Arrayable, JsonSerializable
{
    public array $feature_ids;

    public Collection $bonus;

    /**
     * Create a new OceanBoardFeature instance.
     */
    public function __construct(array $data)
    {
        $this->feature_ids = $data['feature_ids'];
        $this->bonus = collect($data['bonus'] ?? [])->map(fn ($item) => Reward::from($item));
    }

    /**
     * Get the instance as an array.
     *
     * @return array{feature_ids: array, bonus: array}
     */
    public function toArray(): array
    {
        return [
            'feature_ids' => $this->feature_ids,
            'bonus' => $this->bonus,
        ];
    }

    /**
     * Specify the data which should be serialized to JSON.
     *
     * @return array{feature_ids: array, bonus: array}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
