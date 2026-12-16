<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A DEKA-wide connection to an outside service (Settings › Integrations).
 *
 * Written only through Support\Services\PlatformIntegrations, which checks
 * the actor; nothing here is fillable. `secrets` is encrypted and hidden
 * from arrays and JSON, so it never reaches a Livewire payload or the API.
 */
class PlatformIntegration extends Model
{
    protected $table = 'support_platform_integrations';

    protected $guarded = ['*'];

    protected $hidden = ['secrets'];

    protected function casts(): array
    {
        return [
            'options'   => 'array',
            'tested_at' => 'datetime',
        ];
    }
}
