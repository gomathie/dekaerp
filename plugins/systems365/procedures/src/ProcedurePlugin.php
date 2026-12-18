<?php

namespace Systems365\Procedure;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class ProcedurePlugin implements Plugin
{
    public function getId(): string
    {
        return 'procedures';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    /**
     * Only the installed check here: per-company gating is per request
     * (cluster, resources, ProceduresAccess), never in register(), because
     * routes are cached once for every company.
     */
    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel): void {
                $panel
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Systems365\\Procedure\\Filament\\Clusters'
                    )
                    ->discoverPages(
                        in: __DIR__.'/Filament/Clusters/Procedures/Pages',
                        for: 'Systems365\\Procedure\\Filament\\Clusters\\Procedures\\Pages'
                    )
                    ->discoverResources(
                        in: __DIR__.'/Filament/Clusters/Procedures/Resources',
                        for: 'Systems365\\Procedure\\Filament\\Clusters\\Procedures\\Resources'
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
