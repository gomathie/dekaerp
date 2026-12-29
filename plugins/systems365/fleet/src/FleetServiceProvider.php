<?php

namespace Systems365\Fleet;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Systems365\Fleet\Console\Commands\BookingFollowUp;
use Systems365\Fleet\Console\Commands\TelematicsSync;
use Systems365\Fleet\Filament\CompanyIntegrationRows;
use Systems365\Fleet\Filament\OverviewCard;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Support\BookingApprovals;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\ApprovalInbox;
use Systems365\Support\Services\ScheduledWork;

/**
 * Fleet: vehicles, drivers, vehicle types and GPS (docs/completed/fleet-plan.md).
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
            // Vehicle bookings on the phone (TRACE365, 2026-12-22).
            ->hasRoute('api')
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
                // Bookable switch (Fleet plan B1, VB11).
                '2026_12_14_000001_add_is_bookable_to_logistics_vehicles_table',
                // Vehicle bookings (Fleet plan B2).
                '2026_12_14_000002_create_logistics_vehicle_bookings_table',
                '2026_12_14_000003_add_booking_settings_to_fleet_company_settings_table',
                // No-show and late-return follow-up (Fleet plan B5).
                '2026_12_14_000004_add_late_return_notified_at_to_logistics_vehicle_bookings_table',
                // Pick-up and return photos (Fleet plan B5).
                '2026_12_14_000005_add_photos_to_logistics_vehicle_bookings_table',
                // GPS sync runs and position history (Fleet plan T1/T5, VB12).
                '2026_12_15_000001_create_fleet_telematics_runs_table',
                '2026_12_15_000002_create_fleet_vehicle_positions_table',
                // Vehicle and driver documents, driver history, fuel and
                // service log (Logistics plan WP-14, WP-15, O1-O4).
                '2026_12_15_000101_create_logistics_documents_table',
                '2026_12_15_000102_create_logistics_vehicle_assignments_table',
                '2026_12_15_000103_create_logistics_vehicle_log_tables',
                '2026_12_15_000104_add_document_alert_days_to_fleet_company_settings_table',
                // Trailers (Logistics WP-22, G9).
                '2026_12_15_000201_add_is_trailer_to_logistics_vehicle_types_table',
            ])
            ->hasCommand(BookingFollowUp::class)
            ->hasCommand(TelematicsSync::class)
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

        // VB6: no-show after the company's minutes, and one late-return
        // notice, on the shared frequent interval (ScheduledWork::frequently(),
        // 30 minutes by default since 2026-12-28, so the app can sleep).
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            ScheduledWork::frequently($schedule->command('fleet:booking-follow-up'))
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name)
                    && ScheduledWork::waiting(fn (): bool => app(VehicleBookingService::class)->hasFollowUps()));

            // Fleet plan T5 (TQ6, D21): the vehicle list once a day, positions
            // on the shared frequent interval; each queues one job per company.
            $schedule->command('fleet:telematics-sync')
                ->dailyAt('02:30')
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name));

            ScheduledWork::frequently($schedule->command('fleet:telematics-sync --positions'))
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name)
                    && ScheduledWork::waiting(fn (): bool => TelematicsSync::connectedCompanies()->exists()));
        });
    }

    public function packageBooted(): void
    {
        // Settings › Integrations lists this company connection (keyed: a
        // second boot replaces it).
        CompanyIntegrationRows::register();

        // The mobile app's approvals (`GET /me`): whoever may decide some
        // booking of the company, VehicleBookingService's own rule
        // (membership, Fleet on, approve or manage). Keyed: re-boot replaces.
        AppCapabilities::approval('vehicle_booking', fn (User $user, int $companyId): bool => app(VehicleBookingService::class)->mayReview($user, $companyId));
        ApprovalInbox::register('vehicle_booking', BookingApprovals::class);

        // The phone's booking screens (2026-12-22): the form shows only to
        // someone request() would accept, and the review list only to a
        // reviewer, each the service's own rule, never a copy here.
        AppCapabilities::flag('fleet_booking', fn (User $user, int $companyId): bool => app(VehicleBookingService::class)->mayRequest($user, $companyId));
        AppCapabilities::flag('fleet_booking_review', fn (User $user, int $companyId): bool => app(VehicleBookingService::class)->mayReview($user, $companyId));

        // Fleet plan B6: requests waiting, vehicles out now and late returns on
        // the Overview, for booking reviewers of the current company only
        // (OverviewCard::visible()). Keyed, so a second boot replaces rather
        // than duplicates.
        DashboardCardRegistry::card(
            'fleet',
            fn (): bool  => OverviewCard::visible(),
            fn (): array => OverviewCard::data(),
            sort: 55,
        );

        // A section under the Operations tab, so the card and its Needs
        // attention items show there too. Only when Invoices, which owns the
        // Overview, is present; Fleet does not depend on it.
        if (class_exists(OverviewRegistry::class)) {
            OverviewRegistry::register(
                'fleet',
                fn (): string => __('fleet::filament/overview-card.label'),
                [],
                fn (): array => [],
                // Booking reviewers, or anyone who may list documents (WP-14
                // expiry items); each item set checks its own rule.
                fn (): bool => OverviewCard::visible() || OverviewCard::documentsVisible(),
                sort: 75,
                attention: fn (): array => OverviewCard::attention(),
            );
        }
    }
}
