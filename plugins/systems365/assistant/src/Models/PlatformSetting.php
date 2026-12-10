<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * The platform kill switch: one row. Paused stops every question at once,
 * for example during a provider incident (plan §4).
 */
class PlatformSetting extends Model
{
    protected $table = 'assistant_platform_settings';

    protected $attributes = [
        'is_paused' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_paused' => 'boolean',
            'paused_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        if (! Schema::hasTable('assistant_platform_settings')) {
            return new static;
        }

        return static::query()->orderBy('id')->first() ?? new static;
    }

    public static function isPaused(): bool
    {
        return static::current()->is_paused;
    }
}
