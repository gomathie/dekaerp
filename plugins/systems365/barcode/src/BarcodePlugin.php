<?php

namespace Systems365\Barcode;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Systems365\PluginManager\Package;

class BarcodePlugin implements Plugin
{
    public function getId(): string
    {
        return 'barcode';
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

        $panel->when($panel->getId() == 'admin', function (Panel $panel): void {
            $panel->discoverPages(
                in: __DIR__.'/Filament/Pages',
                for: 'Systems365\\Barcode\\Filament\\Pages'
            );
        });
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
