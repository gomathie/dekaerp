<?php

namespace Systems365\Logistics;

use Carbon\CarbonInterface;
use Filament\Panel;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Events\VehicleCostRecorded;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\OdometerHistory;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Logistics\Console\Commands\PostDueContracts;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Events\ShipmentDelivered;
use Systems365\Logistics\Filament\CompanyIntegrationRows;
use Systems365\Logistics\Filament\IntegrationContributions;
use Systems365\Logistics\Filament\Pages\Dashboard as LogisticsDashboard;
use Systems365\Logistics\Filament\PartnerContributions;
use Systems365\Logistics\Filament\Widgets\FleetStatsWidget;
use Systems365\Logistics\Filament\Widgets\ShipmentStatsWidget;
use Systems365\Logistics\Listeners\BookVehicleCostAsExpense;
use Systems365\Logistics\Listeners\CreateShipmentFromOrder;
use Systems365\Logistics\Listeners\RecordDeliveryOnOperation;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\StopLinkService;
use Systems365\Logistics\Support\DriverAccess;
use Systems365\Logistics\Support\ExpenseApprovals;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Logistics\Support\LogisticsSequences;
use Systems365\Logistics\Support\UninstallGuard;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Sale\Events\OrderConfirmed;
use Systems365\Security\Models\User;
use Systems365\Security\Services\PushNotifications;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Filament\Contributions\HomeBlockRegistry;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\ApprovalInbox;
use Systems365\Support\Services\SequenceService;

class LogisticsServiceProvider extends PackageServiceProvider
{
    public static string $name = 'logistics';

    public static string $viewNamespace = 'logistics';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasConfigFile('logistics')
            ->hasMigrations([
                '2026_10_01_000001_create_logistics_service_types_table',
                '2026_10_01_000003_create_logistics_package_types_table',
                '2026_10_01_000004_create_logistics_expense_categories_table',
                '2026_10_01_000005_create_logistics_company_settings_table',
                '2026_10_01_000008_create_logistics_shipments_table',
                '2026_10_01_000009_create_logistics_shipment_lines_table',
                '2026_10_01_000010_create_logistics_trips_table',
                '2026_10_01_000011_create_logistics_trip_shipments_table',
                '2026_10_01_000012_create_logistics_stops_table',
                '2026_10_01_000013_create_logistics_shipment_events_table',
                '2026_10_01_000014_create_logistics_delivery_proofs_table',
                '2026_10_01_000015_create_logistics_stop_links_table',
                '2026_10_01_000016_create_logistics_shipment_charges_table',
                '2026_10_01_000017_create_logistics_shipment_charge_taxes_table',
                '2026_10_01_000018_create_logistics_expenses_table',
                '2026_10_01_000019_create_logistics_shipment_invoices_table',
                '2026_10_01_000020_add_pod_capture_options_to_logistics_tables',
                '2026_10_21_000001_add_confidential_fields_to_logistics_shipments_table',
                '2026_10_21_000002_add_product_fields_to_logistics_shipment_lines_table',
                '2026_10_21_000003_add_telematics_to_logistics_company_settings_table',
                // Vehicles, drivers and vehicle types moved to Fleet (F0); their
                // five migrations are Fleet's now. This one installs Fleet on
                // servers that already run Logistics.
                '2026_12_10_000002_hand_vehicles_to_fleet',
                // Working hours and the off-the-road dispatch check (WP-25).
                '2026_12_11_000001_add_fleet_kpi_settings_to_logistics_company_settings_table',
                // Return shipments and incoterms (WP-24).
                '2026_12_15_000001_add_return_and_incoterm_to_logistics_shipments_table',
                // Customer notifications and the tracking page (WP-16).
                '2026_12_15_000002_create_logistics_tracking_links_table',
                '2026_12_15_000003_add_customer_notifications_to_logistics_company_settings_table',
                // Actual km from the GPS platform (Fleet plan T6, D18).
                '2026_12_15_000010_add_actual_distance_km_to_logistics_trips_table',
                // WP-14 (D17) and §6b O1: the expired-document dispatch check,
                // and fleet contract periods posted as expenses. The second
                // needs Fleet's logistics_documents table (Fleet migrates first:
                // it is a dependency).
                '2026_12_15_000201_add_document_check_to_logistics_company_settings_table',
                '2026_12_15_000202_add_contract_period_to_logistics_expenses_table',
                // Shipments and trips from Inventory deliveries (WP-17).
                '2026_12_15_000201_add_inventory_link_to_logistics_tables',
                // Stop order, planned distance and the routing provider (WP-18).
                '2026_12_15_000202_add_routing_to_logistics_tables',
                // Trailers on trips (WP-22).
                '2026_12_15_000203_add_trailer_to_logistics_trips_table',
                // Parcel templates (WP-20) and rate cards (WP-19).
                '2026_12_15_000301_add_parcel_defaults_to_logistics_package_types_table',
                '2026_12_15_000302_create_logistics_rate_zones_table',
                '2026_12_15_000303_create_logistics_rate_cards_table',
                '2026_12_15_000304_create_logistics_rate_lines_table',
                // Stop lines, van stock and offline capture (plan 11 WF-7/9/12).
                '2026_12_14_000001_create_logistics_loading_tables',
            ])
            ->runsMigrations()
            ->hasCommand(PostDueContracts::class)
            // api: the driver's own trips on the phone (2026-12-23).
            ->hasRoutes(['web', 'api'])
            // Fleet holds the vehicles and drivers trips use (F0; user
            // 2026-12-10: every plan with Logistics includes Fleet).
            ->hasDependencies([
                'products',
                'employees',
                'accounts',
                'fleet',
            ])
            ->hasSeeder('Systems365\\Logistics\\Database\\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                $command
                    ->startWith(function (): void {
                        UninstallGuard::ensureSafe();
                    })
                    ->endWith(function (): void {
                        ChatterCleanupService::purgeForModels([Shipment::class, Trip::class, Expense::class]);

                        SequenceService::purge(codes: LogisticsSequences::CODES);
                    });
            })
            ->icon('logistics');
    }

    /**
     * Phone alert to a driver when a trip becomes theirs (2026-12-31): the
     * trip reaches Assigned, or its driver changes while it is assigned or
     * dispatched. Only the person DriverAccess says is that driver profile
     * in the trip's company (membership and Logistics switch included); a
     * driver with no login gets nothing here.
     *
     * Once per application (container marker): packageBooted() can run
     * again, and a second hook would send twice.
     */
    protected function registerTripPush(): void
    {
        if ($this->app->bound('logistics.trip-push')) {
            return;
        }

        $this->app->instance('logistics.trip-push', true);

        Trip::saved(function (Trip $trip): void {
            $becameAssigned = $trip->wasChanged('state') && $trip->state === TripState::ASSIGNED;
            $driverChanged = $trip->wasChanged('driver_id') && in_array($trip->state, [TripState::ASSIGNED, TripState::DISPATCHED], true);

            if (! $trip->driver_id || ! ($becameAssigned || $driverChanged)) {
                return;
            }

            $companyId = (int) $trip->company_id;
            $userId = Employee::withoutGlobalScopes()
                ->whereKey(Driver::withoutGlobalScopes()->whereKey($trip->driver_id)->value('employee_id'))
                ->where('company_id', $companyId)
                ->value('user_id');
            $user = $userId ? User::query()->find($userId) : null;

            if ((int) DriverAccess::driverFor($user, $companyId)?->getKey() !== (int) $trip->driver_id) {
                return;
            }

            app(PushNotifications::class)->send(
                $companyId,
                [$user],
                'trip',
                (int) $trip->getKey(),
                'logistics::push.trip-assigned.title',
                'logistics::push.trip-assigned.body',
                ['trip' => (string) $trip->name],
            );
        });
    }

    public function packageBooted(): void
    {
        // Fleet's models do not know about trips: Fleet is sold on its own
        // and must not name a Logistics class (F0). Logistics adds the
        // relation, used by the dispatch board and the fleet widget.
        Vehicle::resolveRelationUsing('trips', fn (Vehicle $vehicle) => $vehicle->hasMany(Trip::class));
        Driver::resolveRelationUsing('trips', fn (Driver $driver) => $driver->hasMany(Trip::class));

        // The mobile app's approvals (`GET /me`): ExpenseApproval's own
        // check (the company's Logistics switch, then the approve
        // permission). Keyed: a second boot replaces it.
        AppCapabilities::approval('expense', fn (User $user, int $companyId): bool => LogisticsAccess::enabledFor($companyId)
            && $user->can('approve_logistics_expense'));
        ApprovalInbox::register('expense', ExpenseApprovals::class);

        // `/me` `driver`: the one rule the driver API reads by (DriverAccess),
        // so the app shows the driver screens exactly when the API answers.
        AppCapabilities::flag('driver', fn (User $user, int $companyId): bool => DriverAccess::isDriver($user, $companyId));

        $this->registerTripPush();

        // Settings › Integrations lists this company connection (keyed: a
        // second boot replaces it).
        CompanyIntegrationRows::register();
        // The vehicle cost report (O5) reads a vehicle's expenses the same way.
        Vehicle::resolveRelationUsing('expenses', fn (Vehicle $vehicle) => $vehicle->hasMany(Expense::class));

        // O3: trip start and end readings join Fleet's odometer timeline.
        // Keyed: re-booting replaces it. Asked per vehicle, like the busy
        // check below, because a Fleet-only company has no trips table.
        OdometerHistory::addSource('trip', fn (Vehicle $vehicle, ?CarbonInterface $until, int $limit): array => ! LogisticsAccess::enabledFor((int) $vehicle->company_id) ? [] : Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->whereNotNull('actual_start_at')
            ->when($until, fn ($query) => $query->where('actual_start_at', '<=', $until))
            ->latest('actual_start_at')
            ->limit($limit)
            ->get(['actual_start_at', 'odometer_start', 'actual_end_at', 'odometer_end'])
            ->flatMap(fn (Trip $trip): array => array_values(array_filter([
                $trip->odometer_start !== null ? ['at' => $trip->actual_start_at, 'km' => (float) $trip->odometer_start, 'source' => 'trip'] : null,
                $trip->odometer_end !== null && $trip->actual_end_at && (! $until || $trip->actual_end_at->lte($until))
                    ? ['at' => $trip->actual_end_at, 'km' => (float) $trip->odometer_end, 'source' => 'trip'] : null,
            ])))
            ->all());

        // Fleet plan B2: a vehicle on a planned or running trip is not free
        // to book. Fleet asks through its availability rule and cannot read
        // trips itself. A trip with no start date is not on any calendar yet;
        // one with no end is busy until it ends. Keyed: re-booting replaces it.
        // This provider boots even where Logistics is not installed, so the
        // check first asks whether the vehicle's company uses Logistics: a
        // Fleet-only company (an NGO) has no trips table, and the query
        // stopped every booking there (B2 tests, 2026-12-14).
        VehicleAvailability::busyWhen('trip', fn (Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): bool => LogisticsAccess::enabledFor((int) $vehicle->company_id) && Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->whereIn('state', [TripState::PLANNED, TripState::ASSIGNED, TripState::DISPATCHED, TripState::IN_PROGRESS])
            ->whereRaw('COALESCE(actual_start_at, planned_start_at) < ?', [$until])
            ->whereRaw('(COALESCE(actual_end_at, planned_end_at) IS NULL OR COALESCE(actual_end_at, planned_end_at) > ?)', [$from])
            ->exists());

        // A driver sent on a vehicle booking must not also be on a trip at
        // that time (booking driver assignment, 2026-12-23). Same Logistics
        // and company checks as the vehicle rule above.
        VehicleAvailability::driverBusyWhen('trip', fn (Driver $driver, CarbonInterface $from, CarbonInterface $until): bool => LogisticsAccess::enabledFor((int) $driver->company_id) && Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('driver_id', $driver->getKey())
            ->where('company_id', $driver->company_id)
            ->whereIn('state', [TripState::PLANNED, TripState::ASSIGNED, TripState::DISPATCHED, TripState::IN_PROGRESS])
            ->whereRaw('COALESCE(actual_start_at, planned_start_at) < ?', [$until])
            ->whereRaw('(COALESCE(actual_end_at, planned_end_at) IS NULL OR COALESCE(actual_end_at, planned_end_at) > ?)', [$from])
            ->exists());

        // Fleet plan VB12: GPS movement covered by a trip is not a warning,
        // finished trips included (the busy check above leaves those out,
        // since they no longer stop a booking). Same company and Logistics
        // checks, for the same reasons.
        VehicleAvailability::usedWhen('trip', fn (Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): bool => LogisticsAccess::enabledFor((int) $vehicle->company_id) && Trip::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->where('state', '!=', TripState::CANCELLED)
            ->whereRaw('COALESCE(actual_start_at, planned_start_at) < ?', [$until])
            ->whereRaw('(COALESCE(actual_end_at, planned_end_at) IS NULL OR COALESCE(actual_end_at, planned_end_at) > ?)', [$from])
            ->exists());

        // The Logistics card on the Overview (2026-11-13). Keyed: re-booting replaces it.
        DashboardCardRegistry::card(
            'logistics',
            fn (): bool  => Filament\OverviewCard::visible(),
            fn (): array => Filament\OverviewCard::data(),
            sort: 50,
        );

        // The owner's Home in the mobile app (2026-12-30): the Logistics
        // dashboard's own tiles, for someone who may open that dashboard and
        // see both tiles. The widgets' queries are company scoped, and the
        // API forces the request's company, so another company never counts.
        HomeBlockRegistry::block(
            'trips',
            fn (int $companyId): bool => LogisticsAccess::enabledFor($companyId)
                && LogisticsDashboard::canAccess()
                && FleetStatsWidget::canView()
                && ShipmentStatsWidget::canView(),
            fn (int $companyId, CarbonInterface $today, CarbonInterface $yesterday): array => [
                'on_road'      => FleetStatsWidget::onRoadTrips(),
                'delivered'    => ['today' => ShipmentStatsWidget::deliveredOn($today), 'yesterday' => ShipmentStatsWidget::deliveredOn($yesterday)],
                'failed'       => ['today' => ShipmentStatsWidget::failedOn($today), 'yesterday' => ShipmentStatsWidget::failedOn($yesterday)],
                'vehicles_out' => FleetStatsWidget::vehiclesOut(),
            ],
            sort: 30,
        );

        // A Logistics tab on the Overview (user, 2026-11-14), only when
        // Invoices, which owns the Overview, is installed.
        if (class_exists(OverviewRegistry::class)) {
            OverviewRegistry::register(
                'logistics',
                fn (): string => __('logistics::filament/pages/dashboard.navigation.title'),
                LogisticsDashboard::sectionWidgets(),
                fn (): array => [],
                fn (): bool  => LogisticsDashboard::canAccess(),
                sort: 70,
            );
        }

        $this->registerStopLinkRateLimiter();
        $this->registerTrackingRateLimiter();
        PartnerContributions::register();
        IntegrationContributions::register();
    }

    /**
     * Throttle for the public tracking page (WP-16). Anyone can call it, so
     * both limits apply: per token (hashed into the key, never the plaintext
     * credential in the cache store) and per IP, against walking the token
     * space from one address.
     */
    protected function registerTrackingRateLimiter(): void
    {
        RateLimiter::for('logistics-tracking', function (Request $request): array {
            $token = (string) $request->input('token');

            return [
                Limit::perMinute((int) config('logistics.tracking.per_token_per_minute', 30))
                    ->by('logistics-tracking:token:'.hash('sha256', $token)),
                Limit::perMinute((int) config('logistics.tracking.per_ip_per_minute', 60))
                    ->by('logistics-tracking:ip:'.$request->ip()),
            ];
        });
    }

    /**
     * Throttle for the public POD capture route (WP-5b).
     *
     * Defined in this plugin rather than in AppServiceProvider so it goes away
     * with the plugin. Two limits apply at once, and Laravel enforces both:
     *
     *  - **Per token**, the primary one. This is a multi-tenant application and
     *    drivers share mobile carrier NAT addresses, so keying only on the IP
     *    would let one company's drivers spend another company's budget. Each
     *    company can set its own limit; the default covers a driver opening one
     *    link and submitting it once, with room for a retry.
     *  - **Per IP**, much higher, as a second layer against someone walking the
     *    token space from one address.
     *
     * The token is hashed into the cache key. Keying on the plaintext would put
     * a live credential into the cache store, where it does not belong.
     *
     * Laravel's ThrottleRequests answers a breach with 429 and a Retry-After
     * header of its own, so nothing here has to build that response.
     *
     * @return array<int, Limit>
     */
    protected function registerStopLinkRateLimiter(): void
    {
        RateLimiter::for('logistics-stop-link', function (Request $request): array {
            $token = (string) $request->route('token');

            return [
                Limit::perMinute(StopLinkService::rateLimitFor($token))
                    ->by('logistics-stop-link:token:'.hash('sha256', $token)),
                Limit::perMinute((int) config('logistics.stop_link.per_ip_per_minute', 120))
                    ->by('logistics-stop-link:ip:'.$request->ip()),
            ];
        });
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(LogisticsAccess::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(LogisticsPlugin::make());
        });

        $this->registerSalesIntegration();

        // O1: fleet contract periods become draft expenses once a day.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('logistics:post-due-contracts')
                ->dailyAt('02:30')
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name));
        });
    }

    /**
     * Listen for confirmed sales orders (D1).
     *
     * Registration is unconditional on purpose, and deliberately does NOT try
     * to decide here whether Sales is in use:
     *
     *  - Plugin installation is global, not per company. Sales being installed
     *    says nothing about whether *this* company sells, and Logistics being
     *    installed says nothing about whether this company ships.
     *  - `Package::isPluginInstalled()` reads the database. This runs at
     *    register time, before the database is necessarily reachable, and a
     *    boot-time query against the plugins table is what made
     *    `package:discover` hang for five minutes once already.
     *  - class_exists() would be no help either: every plugin's files are
     *    present in this monorepo whether or not it is installed.
     *
     * Nothing is needed. If Sales is not installed its tables do not exist, no
     * order can be confirmed, and the event never fires. If Sales is installed
     * but a company does not use Logistics, ShipmentFromOrder::shouldConvert()
     * declines on the per-company switch. The decision belongs there, once, in
     * a place that can be tested - not spread across boot.
     */
    protected function registerSalesIntegration(): void
    {
        Event::listen(OrderConfirmed::class, CreateShipmentFromOrder::class);

        // WP-15 (O2): Fleet announces a fuel or service cost; Logistics books
        // it as a draft expense. Fleet must not name Logistics (F0), so the
        // bridge is here. The listener asks the company's switch itself.
        Event::listen(VehicleCostRecorded::class, BookVehicleCostAsExpense::class);
        // WP-17: a delivered shipment notes it on its Inventory delivery.
        // Registered unconditionally for the same reasons; the listener asks
        // InventoryLink whether that company has Inventory before reading.
        Event::listen(ShipmentDelivered::class, RecordDeliveryOnOperation::class);
    }
}
