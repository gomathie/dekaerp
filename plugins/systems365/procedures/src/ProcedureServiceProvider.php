<?php

namespace Systems365\Procedure;

use Filament\Panel;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;

/**
 * Procedures (plan 14, D-SOP-1): a per-company library of written
 * procedures. Granted per company through company_plugin like every module,
 * with no switch of its own; ProceduresAccess is the one rule for who may
 * read, edit, publish and manage tracks.
 */
class ProcedureServiceProvider extends PackageServiceProvider
{
    public static string $name = 'procedures';

    public static string $viewNamespace = 'procedures';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasTranslations()
            // A literal list: support's MigrationRegistrationTest reads it as
            // text, and a constant would make it skip this plugin.
            ->hasMigrations([
                '2026_12_18_000001_create_procedures_spaces_and_folders_table',
            ])
            ->runsMigrations()
            ->hasDependencies([
                'products',
            ])
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                //
            })
            ->icon('procedures');
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ProcedurePlugin::make());
        });
    }
}
