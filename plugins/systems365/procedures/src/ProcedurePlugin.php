<?php

namespace Systems365\Procedure;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Support\Filament\Resources\LetterResource;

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

        // Letters live under Procedures (owner, 2026-12-26). Placed here, not
        // per company, because the cluster decides the cached route; access
        // stays LetterPolicy. Old /admin/settings/letters links redirect
        // (routes/web.php of this plugin).
        LetterResource::placeIn(Procedures::class);

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel): void {
                $panel
                    // Finds the cluster's pages and resources too. Discovering
                    // those folders again put every menu entry there twice.
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Systems365\\Procedure\\Filament\\Clusters'
                    );
            });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
