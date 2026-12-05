<?php

namespace Systems365\Contact;

use Filament\Panel;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;

class ContactServiceProvider extends PackageServiceProvider
{
    public static string $name = 'contacts';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasTranslations()
            ->hasInstallCommand(function (InstallCommand $command) {})
            ->hasUninstallCommand(function (UninstallCommand $command) {})
            ->icon('contacts');
    }

    public function packageBooted(): void
    {
        //
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ContactPlugin::make());
        });
    }
}
