<?php

namespace Systems365\Support;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Console\Scheduling\Event as SchedulingEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use RuntimeException;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Security\Livewire\AcceptInvitation;
use Systems365\Security\Models\Role;
use Systems365\Security\Policies\RolePolicy;
use Systems365\Support\Console\Commands\FinishNumberLayoutUpgrade;
use Systems365\Support\Console\Commands\SyncExchangeRates;
use Systems365\Support\Database\Dialects\DatabaseDialect;
use Systems365\Support\Database\Dialects\MySqlDialect;
use Systems365\Support\Database\Dialects\PostgresDialect;
use Systems365\Support\Filament\Clusters\Settings;
use Systems365\Support\Http\Controllers\CompanyContextController;
use Systems365\Support\Http\Middleware\ResolveApiCompany;
use Systems365\Support\Livewire\QuickNavigation;
use Systems365\Support\Services\ApiReference;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\GuideLibrary;
use Systems365\Support\Traits\HasFilamentDefaults;
use Systems365\Support\Traits\HasRouterMacros;
use Systems365\Support\Traits\HasRtlSupport;

class SupportServiceProvider extends PackageServiceProvider
{
    use HasFilamentDefaults;
    use HasRouterMacros;
    use HasRtlSupport;

    public static string $name = 'support';

    public static string $viewNamespace = 'support';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->isCore()
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['api', 'web'])
            ->hasMigrations([
                '2024_11_05_105102_create_plugins_table',
                '2024_11_05_105112_create_plugin_dependencies_table',
                '2024_12_06_061927_create_currencies_table',
                '2024_12_10_092651_create_countries_table',
                '2024_12_10_092657_create_states_table',
                '2024_12_10_092657_create_companies_table',
                '2024_12_10_100944_create_user_allowed_companies_table',
                '2024_12_10_101420_create_banks_table',
                '2024_12_12_114620_create_activity_plans_table',
                '2024_12_12_115256_create_activity_types_table',
                '2024_12_12_115728_create_activity_plan_templates_table',
                '2024_12_17_082318_create_activity_type_suggestions_table',
                '2025_01_03_061444_create_email_templates_table',
                '2025_01_03_061445_create_email_logs_table',
                '2025_01_03_105625_create_unit_of_measure_categories_table',
                '2025_01_03_105627_create_unit_of_measures_table',
                '2025_01_07_125015_add_partner_id_to_companies_table',
                '2025_01_09_111545_create_utm_mediums_table',
                '2025_01_09_114324_create_utm_sources_table',
                '2025_01_10_094256_create_utm_stages_table',
                '2025_01_10_094325_create_utm_campaigns_table',
                '2025_04_04_061507_add_address_columns_in_companies_table',
                '2025_04_04_062023_alter_companies_table',
                '2025_08_08_104317_alter_utm_stages_table',
                '2025_08_08_104814_alter_utm_campaigns_table',
                '2025_10_10_080114_create_currency_rates_table',
                '2025_11_14_102615_alter_currency_rates_table',
                '2026_03_18_000001_alter_unit_of_measures_factor_precision',
                '2026_04_02_000001_create_calendars_table',
                '2026_04_29_065935_add_resource_columns_in_calendar_leaves_table',
                '2026_05_01_065935_add_resource_columns_in_calendar_attendances_table',
                '2026_07_10_000000_fix_unit_of_measures_factor_precision',
                '2026_07_16_000001_create_quick_navigation_favorites_table',
                '2026_07_30_110000_null_company_on_utm_campaigns',
                '2026_08_03_120000_create_sequences_table',
                '2026_10_26_000001_activate_zambian_kwacha_currency',
                // SAAS-06: seats are a per-company limit. `null` = unlimited.
                '2026_10_28_000004_add_seat_limit_to_companies_table',
                // D-SAAS-11: test or commercial. Existing companies stay commercial.
                '2026_11_09_000004_add_account_type_to_companies_table',
                '2026_11_12_000001_add_whats_new_seen_version_to_users_table',
                '2026_11_13_000001_create_company_currencies_table',
                // A company's own outgoing mail server (D16, 2026-11-30).
                '2026_11_30_000001_create_support_company_mail_servers_table',
                // D16: encrypted provider settings per company; no vendor columns.
                '2026_11_30_000002_create_support_company_sms_providers_table',
                // Rates kept to 12 decimals: weak company currencies (2026-12-04).
                '2026_12_04_000001_widen_currency_rates_rate_precision',
                // UF-037: one counter per period, so a back-dated document never reuses a number.
                '2026_12_05_000001_add_period_numbers_to_sequences_table',
                // Rebrand R3: stored class names follow the code to the Systems365 namespace.
                '2026_12_06_000001_rename_webkul_class_names',
                // Owner, 2026-12-09: per-company yearly restart for orders and transfers; read-only skips recorded.
                '2026_12_07_000000_create_support_company_numbering_table',
                // Owner, 2026-12-07: existing sequences move to INV-260412; customised ones stay.
                '2026_12_07_000001_move_sequences_to_the_modern_number_layout',
                // 2026-12-10: the same for order counters still in the old SO/ and PO/ layout.
                '2026_12_10_000001_move_slash_order_sequences_to_the_modern_number_layout',
                // Settings › Integrations: DEKA-wide service keys (2026-12-16).
                '2026_12_16_000001_create_support_platform_integrations_table',
                // Mobile app, 2026-12-19: one Idempotency-Key store for every API write.
                '2026_12_19_000001_create_support_api_idempotency_keys_table',
                '2026_12_23_000001_create_support_letters_table',
                '2026_12_24_000001_create_support_company_letterheads_table',
                // Details a company leaves off its printed documents (2026-12-26).
                '2026_12_26_000001_add_print_hidden_to_companies_table',
                '2026_12_29_000001_make_companies_print_hidden_jsonb',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2026_06_12_000001_create_brand_settings',
            ])
            ->runsSettings()
            ->hasCommands([SyncExchangeRates::class, FinishNumberLayoutUpgrade::class])
            ->hasSeeder('Systems365\\Support\\Database\\Seeders\\DatabaseSeeder');
    }

    /**
     * Daily exchange rates (user, 2026-11-22), before the 02:15 billing run.
     * Watched by a Sentry cron monitor like the billing jobs: a stopped
     * scheduler would otherwise leave every rate silently stale.
     */
    protected function scheduleExchangeRates(): void
    {
        $register = function (Schedule $schedule): void {
            foreach ($schedule->events() as $event) {
                if (str_contains((string) $event->command, 'currencies:sync-rates')) {
                    return;
                }
            }

            // Companies the number layout upgrade skipped while read-only
            // are converted once they can be written to again (owner,
            // 2026-12-09). Hourly, so a company that pays is done the same
            // hour; the table check covers a deploy's code going live before
            // its migrate.
            $schedule->command('sequences:finish-layout-upgrade')
                ->hourly()
                ->withoutOverlapping()
                ->when(fn (): bool => Schema::hasTable('support_company_numbering'));

            $event = $schedule->command('currencies:sync-rates')
                ->dailyAt('01:30')
                ->withoutOverlapping()
                ->name('currencies-sync-rates');

            if (SchedulingEvent::hasMacro('sentryMonitor')) {
                $event->sentryMonitor('currencies-sync-rates', checkInMargin: 30, maxRuntime: 10);
            }
        };

        $this->app->afterResolving(Schedule::class, $register);

        if ($this->app->resolved(Schedule::class)) {
            $register($this->app->make(Schedule::class));
        }
    }

    public function packageBooted(): void
    {
        Gate::before(function ($user, string $ability) {
            if ($ability !== 'bypass_company_scope') {
                return null;
            }

            if ($user && method_exists($user, 'hasRole') && $user->hasRole(array_filter([config('filament-shield.super_admin.name'), 'super_admin']))) {
                return true;
            }

            return null;
        });

        Livewire::component('accept-invitation', AcceptInvitation::class);

        $this->scheduleExchangeRates();

        Route::post('company-context/set', [CompanyContextController::class, 'set'])
            ->middleware(['web', 'auth'])
            ->name('company-context.set');

        // The Settings list grew past one screen (user, 2026-12-10): only the
        // current group starts open, with a search box above the groups.
        // Decided per page from its render-hook scopes, which are the page and
        // its resource; clusters are not scopes, so each is asked for its own.
        FilamentView::registerRenderHook(
            PanelsRenderHook::PAGE_SUB_NAVIGATION_SIDEBAR_BEFORE,
            function (array $scopes): string {
                foreach ($scopes as $scope) {
                    if (is_string($scope) && method_exists($scope, 'getCluster') && $scope::getCluster() === Settings::class) {
                        return view('support::settings-menu')->render();
                    }
                }

                return '';
            },
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
            function (): string {
                if (filament()->getCurrentPanel()?->getId() !== 'admin') {
                    return '';
                }

                return view('support::company-switcher', [
                    'companies'             => app(CompanyContext::class)->allowedCompanies(),
                    'active'                => app(CompanyContext::class)->activeIds(),
                    'canSwitch'             => app(CompanyContext::class)->canSwitchCompanies(),
                    'allCompaniesActive'    => app(CompanyContext::class)->allCompaniesActive(),
                    'canSelectAllCompanies' => app(CompanyContext::class)->canSwitchCompanies()
                        && app(CompanyContext::class)->seesAllCompanies(),
                ])->render();
            },
        );

        Livewire::component('quick-navigation', QuickNavigation::class);

        Gate::policy(Role::class, RolePolicy::class);

        $this->app['router']->get('cache/{filename}', [
            'uses' => 'Systems365\Support\Http\Controllers\ImageCacheController@getImage',
            'as'   => 'image_cache',
        ])->where(['filename' => '[ \w\\.\\/\\-\\@\(\)\=]+']);

        FilamentAsset::register([
            Css::make('support', __DIR__.'/../resources/dist/support.css'),
            // Chart entrance animations and gradients for the module dashboards
            // (docs/completed/dashboards-plan.md DB-1). Published to public/js/support/.
            Js::make('dashboard-charts', __DIR__.'/../resources/js/dashboard-charts.js'),
        ], 'support');

        $this->registerFilamentDefaults();

        $this->registerRtlSupport();
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(SettingsRegistry::class);

        $this->app->singleton(DatabaseDialect::class, function () {
            $driver = DB::connection()->getDriverName();

            return match ($driver) {
                'pgsql'            => new PostgresDialect,
                'mysql', 'mariadb' => new MySqlDialect,
                default            => throw new RuntimeException(
                    "No DatabaseDialect implementation is registered for the [{$driver}] database driver. ".
                    'Supported drivers: mysql, mariadb, pgsql.'
                ),
            };
        });

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(SupportPlugin::make());
        });

        $this->app->scoped(CompanyContext::class);

        // Applied to every plugin's API route file, before the plugin
        // entitlement guard, so the selected company is what entitlement is
        // judged against. Aliased here rather than in bootstrap/app.php so the
        // middleware ships with the plugin that owns CompanyContext.
        $this->app['router']->aliasMiddleware('api.company', ResolveApiCompany::class);

        // Scoped: guide.json is around 620KB, so it is decoded once per request
        // rather than once per page object asking for it.
        $this->app->scoped(GuideLibrary::class);

        // Scoped for the same reason: the endpoint files are hashed and, when
        // they change, parsed once per request at most.
        $this->app->scoped(ApiReference::class);

        $this->registerLanguageSwitch();

        $this->registerHooks();

        $this->registerRouterMacros();
    }
}
