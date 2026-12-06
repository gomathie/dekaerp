<?php

namespace Systems365\Attendance;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class AttendancePlugin implements Plugin
{
    public function getId(): string
    {
        return 'attendances';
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

        $panel->when($panel->getId() === 'admin', function (Panel $panel): void {
            $panel
                ->discoverResources(
                    in: __DIR__.'/Filament/Resources',
                    for: 'Systems365\\Attendance\\Filament\\Resources',
                )
                ->discoverPages(
                    in: __DIR__.'/Filament/Pages',
                    for: 'Systems365\\Attendance\\Filament\\Pages',
                )
                ->discoverClusters(
                    in: __DIR__.'/Filament/Clusters',
                    for: 'Systems365\\Attendance\\Filament\\Clusters',
                );
        });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
