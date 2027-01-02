<?php

namespace Systems365\WaterFactory;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Manufacturing\Support\BusinessTypes;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Security\Services\RoleTemplateProvisioner;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Filament\Contributions\HomeBlockRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\AppCapabilities;
use Systems365\WaterFactory\Console\Commands\MonitorFactory;
use Systems365\WaterFactory\Filament\OverviewCard;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\Closeout;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\CreditCustomer;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Policies\BaggerPolicy;
use Systems365\WaterFactory\Policies\CloseoutPolicy;
use Systems365\WaterFactory\Policies\CreditCustomerPolicy;
use Systems365\WaterFactory\Policies\DifferencePolicy;
use Systems365\WaterFactory\Policies\FactoryDayPolicy;
use Systems365\WaterFactory\Policies\GateCollectionPolicy;
use Systems365\WaterFactory\Policies\GateDriverPolicy;
use Systems365\WaterFactory\Policies\GateLoadPolicy;
use Systems365\WaterFactory\Policies\GateSalePolicy;
use Systems365\WaterFactory\Policies\ShiftPolicy;
use Systems365\WaterFactory\Services\CompanyProvisioner;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateSales;
use Systems365\WaterFactory\Services\MaterialCheck;
use Systems365\WaterFactory\Support\OwnerHome;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Optional water factory workspace (plan 11 WF-1). Generic lot hold and
 * output cost live in Inventory; this plugin only adds the company switch
 * and the setup screens.
 */
class WaterFactoryServiceProvider extends PackageServiceProvider
{
    public static string $name = 'water-factory';

    public static string $viewNamespace = 'water-factory';

    protected static bool $firstInstall = false;

    /**
     * Gives the factory role templates their Water factory permissions, once,
     * on the plugin's first install. The deploy sync creates those templates
     * before anyone installs the plugin, so they start without them, and a
     * Production operator could not submit a shift (2026-12-17). A re-install
     * grants nothing, so a removal on the Roles screen survives.
     *
     * @return int permissions added
     */
    public static function grantToRoleTemplates(): int
    {
        $provisioner = app(RoleTemplateProvisioner::class);

        return collect(array_keys(RoleTemplateProvisioner::TEMPLATES))
            ->sum(fn (string $template): int => $provisioner->addPluginPermissions($template, 'water_factory'));
    }

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('api')
            // A literal list: support's MigrationRegistrationTest reads it as
            // text, and a constant would make it skip this plugin.
            ->hasMigrations([
                '2026_12_14_000001_create_water_factory_company_settings_table',
                '2026_12_14_000002_add_factory_defaults_to_water_factory_company_settings',
                '2026_12_14_000003_create_water_factory_shifts_table',
                '2026_12_14_000004_create_water_factory_qc_results_table',
                '2026_12_14_000005_create_water_factory_closeouts_table',
                '2026_12_21_000001_add_flow_parts_to_water_factory_company_settings',
                '2026_12_21_000002_create_water_factory_baggers_table',
                '2026_12_21_000003_create_water_factory_material_check_tables',
                '2026_12_21_000004_create_water_factory_bagger_lines_table',
                '2026_12_21_000005_create_water_factory_gate_tables',
                '2026_12_21_000006_create_water_factory_gate_drivers_table',
                '2026_12_21_000007_create_water_factory_gate_collections_tables',
                '2026_12_21_000008_create_water_factory_days_table',
                '2026_12_22_000001_add_undo_to_water_factory_differences',
            ])
            ->runsMigrations()
            ->hasCommands([MonitorFactory::class])
            // Logistics and Fleet stay install dependencies: the closeout and
            // loading tables hold foreign keys to Logistics trips, and
            // installing without them failed (2027-01-02). Installing is
            // global; what a company uses is decided per company, and there
            // Logistics and Fleet are optional (TruckDeliveries).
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
                    ->startWith(function (): void {
                        static::$firstInstall = ! Package::isPluginInstalled(static::$name);
                    })
                    ->installDependencies()
                    ->runsMigrations()
                    ->afterPermissions(function (): void {
                        if (static::$firstInstall) {
                            static::grantToRoleTemplates();
                        }
                    });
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
        CompanyContributions::register();

        Gate::policy(Shift::class, ShiftPolicy::class);
        Gate::policy(Closeout::class, CloseoutPolicy::class);
        Gate::policy(Bagger::class, BaggerPolicy::class);
        Gate::policy(GateSale::class, GateSalePolicy::class);
        Gate::policy(CreditCustomer::class, CreditCustomerPolicy::class);
        Gate::policy(GateCollection::class, GateCollectionPolicy::class);
        Gate::policy(GateLoad::class, GateLoadPolicy::class);
        Gate::policy(GateDriver::class, GateDriverPolicy::class);
        Gate::policy(FactoryDay::class, FactoryDayPolicy::class);
        Gate::policy(Difference::class, DifferencePolicy::class);

        // The mobile app's quality check (`GET /me`), from the rule
        // BatchReleaseService guards with: the company's factory switch,
        // then the lot release permission. Keyed: a second boot replaces it.
        AppCapabilities::flag('quality_check', fn (User $user, int $companyId): bool => WaterFactoryAccess::enabledFor($companyId)
            && $user->can(LotQuality::PERMISSION_RELEASE));

        // D-GF-16: the phone shows "Money held by" only to someone who may
        // record gate money for a guard without a smartphone.
        AppCapabilities::flag('gate_collections_for_others', fn (User $user, int $companyId): bool => WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses(GateCollections::PART)
            && $user->can(GateCollections::PERMISSION_FOR_OTHERS));

        // GF-11 (§8a names agreed with the app): the day close and the
        // differences screens, each from the rule its service guards with.
        AppCapabilities::flag('day_close', fn (User $user, int $companyId): bool => WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses(FactoryDays::PART)
            && $user->can(FactoryDays::PERMISSION_CLOSE));

        AppCapabilities::flag('differences', fn (User $user, int $companyId): bool => WaterFactoryAccess::enabledFor($companyId)
            && $user->can(DifferenceDecisions::PERMISSION));

        // Gate duty screens (2026-12-22): each flag is the factory switch,
        // the company's flow part and the right its service guards with, so
        // the phone shows a screen only where the write would be allowed.
        $duty = fn (string $part, string $permission): \Closure => fn (User $user, int $companyId): bool => WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses($part)
            && $user->can($permission);

        AppCapabilities::flag('gate_sale', $duty('gate_sales', GateSales::PERMISSION_SELL));
        AppCapabilities::flag('gate_loading', $duty('gate_sales', GateSales::PERMISSION_LOAD));
        AppCapabilities::flag('invoice_waiting', $duty('gate_sales', GateSales::PERMISSION_SELL));
        AppCapabilities::flag('gate_collections', $duty(GateCollections::PART, GateCollections::PERMISSION_RECORD));
        AppCapabilities::flag('handover', $duty(GateCollections::PART, GateCollections::PERMISSION_HANDOVER));
        // Shift screens (2026-12-22): sent only now the shift endpoints exist;
        // held false before, so the phone opened no screen without its calls.
        AppCapabilities::flag('materials', $duty('material_check', MaterialCheck::PERMISSION));
        AppCapabilities::flag('bagger_register', $duty('bagger_register', 'update_water_factory_shift'));

        // GF-13 (D-GF-17): "What does your company make?" on Manufacturing.
        // Available only while the company's plan holds Water factory; the
        // current type is read from the factory switch itself.
        BusinessTypes::register(
            'sachet_water',
            fn (): string => __('water-factory::filament/clusters/configurations/pages/manage-settings.business-type'),
            fn (int $companyId): bool => PluginEntitlement::enabledForCompany(WaterFactoryAccess::PLUGIN, $companyId),
            fn (int $companyId): bool => WaterFactoryAccess::enabledFor($companyId),
            fn (Company $company) => app(CompanyProvisioner::class)->enableForBusinessType($company),
        );

        DashboardCardRegistry::card(
            'water-factory',
            fn (): bool => OverviewCard::visible(),
            fn (): array => OverviewCard::data(),
            sort: 15,
        );

        // The owner's Home in the mobile app (2026-12-30): the factory and
        // the gate, each beside yesterday, from the closing report's rule.
        HomeBlockRegistry::block('factory', fn (int $companyId): bool => OwnerHome::factoryVisible($companyId), fn (int $companyId, Carbon $today, Carbon $yesterday): array => OwnerHome::factory($companyId, $today, $yesterday), sort: 10);
        HomeBlockRegistry::block('gate', fn (int $companyId): bool => OwnerHome::gateVisible($companyId), fn (int $companyId, Carbon $today, Carbon $yesterday): array => OwnerHome::gate($companyId, $today, $yesterday), sort: 20);

        $this->app->booted(function (): void {
            if ($this->app->runningInConsole() && $this->app->bound(Schedule::class) && ! $this->app->bound('water-factory.monitor.scheduled')) {
                $this->app->instance('water-factory.monitor.scheduled', true);
                // Only where the plugin is installed: its tables do not exist
                // elsewhere, and the check failed every morning (DEKAERP-2V).
                $this->app->make(Schedule::class)
                    ->command('water-factory:monitor')
                    ->dailyAt('07:30')
                    ->withoutOverlapping()
                    ->when(fn (): bool => Package::isPluginInstalled(static::$name));
            }
        });
    }
}
