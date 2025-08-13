<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasVerbsState
{
    public function state(): Attribute
    {
        if (property_exists($this, 'stateClass')) {
            $stateClass = $this->stateClass;
        } else {
            $stateClass = '\\App\\States\\'.class_basename($this).'State';
        }

        return Attribute::make(
            get: fn () => $stateClass::load($this->id),
        );
    }
}
