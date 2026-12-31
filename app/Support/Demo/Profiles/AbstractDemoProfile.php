<?php

namespace App\Support\Demo\Profiles;

/**
 * Empty defaults, so a profile states only what its business has and a
 * method added to DemoProfile later does not break existing profiles.
 */
abstract class AbstractDemoProfile implements DemoProfile
{
    public function suppliers(): array
    {
        return [];
    }

    public function employees(): array
    {
        return [];
    }

    public function vehicles(): array
    {
        return [];
    }

    public function purchasePlan(): array
    {
        return [];
    }

    public function quotations(): array
    {
        return [];
    }

    public function expenses(): array
    {
        return [];
    }

    public function procedures(): array
    {
        return [];
    }

    public function extras(): array
    {
        return [];
    }

    /**
     * The profile for a --profile value; unknown values are refused.
     */
    public static function for(string $key): DemoProfile
    {
        return match ($key) {
            'water'   => new WaterProfile,
            'tech'    => new TechProfile,
            'service' => new ServiceProfile,
            default   => throw new \InvalidArgumentException("Unknown demo profile \"{$key}\"."),
        };
    }
}
