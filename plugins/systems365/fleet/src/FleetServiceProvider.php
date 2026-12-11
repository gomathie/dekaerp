<?php

namespace Systems365\Fleet;

use Filament\Panel;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;

/**
 * Fleet: vehicles, drivers, vehicle types and GPS (docs/planned/03-fleet-plan.md).
 *
 * Extracted from Logistics in F0 (VB10 = C). The tables keep their
 * logistics_* names: the models set $table, so no data was copied, trips keep
 * their foreign keys, and rollback is a code revert. The five migrations that
 * create them moved here with their names unchanged, so a server that already
 * ran them skips them. Old /admin/logistics/fleet addresses redirect in
 * routes/web.php.
 */
class FleetServiceProvider extends PackageServiceProvider
{
    public static string $name = 'fleet';

    public static string $viewNamespace = 'fleet';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasTranslations()
            // A literal list: support's MigrationRegistrationTest reads it as
            // text, and a constant would make it skip this plugin. The
            // first five keep their Logistics file names so servers that
            // ran them under Logistics see them as done.
            ->hasMigrations([
                '2026_10_01_000002_create_logistics_vehicle_types_table',
                '2026_10_01_000006_create_logistics_drivers_table',
                '2026_10_01_000007_create_logistics_vehicles_table',
                '2026_10_21_000004_add_location_to_logistics_vehicles_table',
                '2026_10_21_000005_add_telematics_agent_id_to_logistics_vehicles_table',
                '2026_12_10_000001_create_fleet_company_settings_table',
                // Off-the-road periods (Logistics WP-25, Fleet plan B1).
                '2026_12_11_000001_create_logistics_vehicle_downtimes_table',
            ])
            ->runsMigrations()
            ->hasDependencies([
                'employees',
            ])
            ->hasSeeder('Systems365\\Fleet\\Database\\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                //
            })
            ->icon('fleet');
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(FleetAccess::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(FleetPlugin::make());
        });
    }
}
