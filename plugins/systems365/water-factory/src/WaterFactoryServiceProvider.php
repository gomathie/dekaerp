<?php

namespace Systems365\WaterFactory;

use Filament\Panel;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Illuminate\Support\Facades\Gate;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Policies\ShiftPolicy;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Optional water factory workspace (plan 13 WF-1). Generic lot hold and
 * output cost live in Inventory; this plugin only adds the company switch
 * and the setup screens.
 */
class WaterFactoryServiceProvider extends PackageServiceProvider
{
    public static string $name = 'water-factory';

    public static string $viewNamespace = 'water-factory';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            // A literal list: support's MigrationRegistrationTest reads it as
            // text, and a constant would make it skip this plugin.
            ->hasMigrations([
                '2026_12_14_000001_create_water_factory_company_settings_table',
                '2026_12_14_000002_add_factory_defaults_to_water_factory_company_settings',
                '2026_12_14_000003_create_water_factory_shifts_table',
                '2026_12_14_000004_create_water_factory_qc_results_table',
                '2026_12_14_000005_create_water_factory_closeouts_table',
            ])
            ->runsMigrations()
            ->hasCommands([\Systems365\WaterFactory\Console\Commands\MonitorFactory::class])
            ->hasDependencies([
                'manufacturing',
                'inventories',
                'logistics',
                'fleet',
                'sales',
                'accounts',
            ])
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                //
            })
            ->icon('water-factory');
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(WaterFactoryAccess::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(WaterFactoryPlugin::make());
        });
    }

    public function packageBooted(): void
    {
        Gate::policy(Shift::class, ShiftPolicy::class);
        Gate::policy(\Systems365\WaterFactory\Models\Closeout::class, \Systems365\WaterFactory\Policies\CloseoutPolicy::class);

        \Systems365\Support\Filament\Contributions\DashboardCardRegistry::card(
            'water-factory',
            fn (): bool => \Systems365\WaterFactory\Filament\OverviewCard::visible(),
            fn (): array => \Systems365\WaterFactory\Filament\OverviewCard::data(),
            sort: 15,
        );

        $this->app->booted(function (): void {
            if ($this->app->runningInConsole() && $this->app->bound(\Illuminate\Console\Scheduling\Schedule::class) && ! $this->app->bound('water-factory.monitor.scheduled')) {
                $this->app->instance('water-factory.monitor.scheduled', true);
                $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)->command('water-factory:monitor')->dailyAt('07:30')->withoutOverlapping();
            }
        });
    }
}
