<?php

namespace Systems365\WaterFactory;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class WaterFactoryPlugin implements Plugin
{
    public function getId(): string
    {
        return 'water-factory';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Only the installed check here: per-company gating is per request
     * (clusters, pages), never in register() (routes are cached once for
     * every company).
     */
    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel): void {
                $panel
                    ->discoverPages(
                        in: __DIR__.'/Filament/Pages',
                        for: 'Systems365\\WaterFactory\\Filament\\Pages'
                    )
                    // Finds the cluster's pages and resources too. Discovering
                    // its resources again put those menu entries there twice.
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Systems365\\WaterFactory\\Filament\\Clusters'
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
