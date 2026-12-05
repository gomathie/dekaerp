<?php

namespace Systems365\Support;

class SettingsRegistry
{
    protected array $resolved = [];

    public function get(string $settings): object
    {
        $settings = ltrim($settings, '\\');

        return $this->resolved[$settings] ??= app($settings);
    }
}
