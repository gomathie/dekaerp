<?php

namespace Systems365\CustomerMessage;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class CustomerMessagePlugin implements Plugin
{
    public function getId(): string
    {
        return 'customer-messages';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Only the global install is checked here. Per-company gating is in
     * canAccess()/canViewAny() and the policy: routes are cached once for
     * every company.
     */
    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel->when($panel->getId() === 'admin', function (Panel $panel): void {
            $panel
                ->discoverResources(
                    in: __DIR__.'/Filament/Resources',
                    for: 'Systems365\\CustomerMessage\\Filament\\Resources',
                )
                ->discoverPages(
                    in: __DIR__.'/Filament/Pages',
                    for: 'Systems365\\CustomerMessage\\Filament\\Pages',
                );
        });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
