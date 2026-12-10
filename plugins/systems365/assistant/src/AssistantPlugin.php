<?php

namespace Systems365\Assistant;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class AssistantPlugin implements Plugin
{
    public function getId(): string
    {
        return 'assistant';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Only the global install is checked here. Routes are cached once for
     * every company, so the company's grant and its own switch are decided
     * per request in canAccess() and AssistantAccess, never here.
     */
    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel->when($panel->getId() === 'admin', function (Panel $panel): void {
            $panel->discoverPages(
                in: __DIR__.'/Filament/Pages',
                for: 'Systems365\\Assistant\\Filament\\Pages',
            );
        });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
