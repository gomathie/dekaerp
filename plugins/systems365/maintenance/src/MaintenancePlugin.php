<?php

namespace Systems365\Maintenance;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\FullCalendar\FullCalendarPlugin;
use Systems365\PluginManager\Package;

class MaintenancePlugin implements Plugin
{
    public function getId(): string
    {
        return 'maintenance';
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public function register(Panel $panel): void
    {
        if (! Package::isPluginInstalled($this->getId())) {
            return;
        }

        $panel
            ->when($panel->getId() == 'admin', function (Panel $panel): void {
                $panel
                    ->discoverResources(
                        in: __DIR__.'/Filament/Resources',
                        for: 'Systems365\\Maintenance\\Filament\\Resources'
                    )
                    ->discoverPages(
                        in: __DIR__.'/Filament/Pages',
                        for: 'Systems365\\Maintenance\\Filament\\Pages'
                    )
                    ->discoverClusters(
                        in: __DIR__.'/Filament/Clusters',
                        for: 'Systems365\\Maintenance\\Filament\\Clusters'
                    )
                    ->discoverWidgets(
                        in: __DIR__.'/Filament/Widgets',
                        for: 'Systems365\\Maintenance\\Filament\\Widgets'
                    );
            })
            ->plugin(
                FullCalendarPlugin::make()
                    ->selectable()
                    ->setPlugins(['multiMonth'])
            );
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
