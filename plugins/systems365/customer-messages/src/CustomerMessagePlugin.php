<?php

namespace Systems365\CustomerMessage;

use Filament\Contracts\Plugin;
use Filament\Panel;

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
     * Nothing is checked here. This is a core plugin (part of Contacts for
     * every company, user 2026-12-07): it has no row in `plugins`, so
     * Package::isPluginInstalled() is always false and would leave the
     * message pages without routes. The current company is not read either:
     * routes are cached once for every company. Who may open a page is
     * decided per request, in canAccess()/canViewAny() and the policy.
     */
    public function register(Panel $panel): void
    {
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
