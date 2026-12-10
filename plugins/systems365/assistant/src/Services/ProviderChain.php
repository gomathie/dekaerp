<?php

namespace Systems365\Assistant\Services;

use Laravel\Ai\Enums\Lab;

/**
 * The providers to try, in order (user, 2026-12-10: "the key available will
 * power it just in case one key is unavailable").
 *
 * A provider is offered only when its key is set in config/ai.php (from the
 * environment). laravel/ai tries the next one when a provider fails or is
 * rate-limited. Keys are read here only to test that they are set; they are
 * never logged or returned.
 */
class ProviderChain
{
    /**
     * @var array<string, Lab>
     */
    protected const LABS = [
        'anthropic' => Lab::Anthropic,
        'openai'    => Lab::OpenAI,
        'gemini'    => Lab::Gemini,
        'deepseek'  => Lab::DeepSeek,
    ];

    /**
     * Provider => model, in the configured order, for those with a key.
     *
     * @return array<string, string|null>
     */
    public static function configured(): array
    {
        $chain = [];

        foreach ((array) config('assistant.providers', []) as $name => $model) {
            if (! array_key_exists($name, static::LABS) || blank(config("ai.providers.{$name}.key"))) {
                continue;
            }

            $chain[$name] = filled($model) ? (string) $model : null;
        }

        return $chain;
    }

    public static function isAvailable(): bool
    {
        return static::configured() !== [];
    }

    /**
     * In the shape prompt() takes for failover.
     *
     * Provider name => model; a null model is the provider's own default.
     *
     * @return array<string, string|null>
     */
    public static function forPrompt(): array
    {
        $providers = [];

        foreach (static::configured() as $name => $model) {
            $providers[static::LABS[$name]->value] = $model;
        }

        return $providers;
    }
}
