<?php

namespace App\States\Traits;

use App\Attributes\PublicStateProperty;

trait HasPublicProperties
{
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

        if (empty($publicProperties)) {
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                $publicProperties[$property->getName()] = $this->{$property->getName()};
            }
        }

        return $publicProperties;
    }
}
