<?php

namespace Systems365\Inventory;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Actions\UpdateQuantityAction;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Schemas\InventoryProductSchema;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Support\QuantityResolver;
use Systems365\Inventory\Filament\Pages\Overview;
use Systems365\Inventory\Filament\Widgets\InventoryHeadlineWidget;
use Systems365\Inventory\Filament\Widgets\OperationTypeCardWidget;
use Systems365\Inventory\Listeners\ProvisionWarehouseOnGrant;
use Systems365\Inventory\Models\Delivery;
use Systems365\Inventory\Models\InternalTransfer;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Product as InventoryProduct;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Receipt;
use Systems365\Inventory\Models\Route;
use Systems365\Inventory\Models\Scrap;
use Systems365\Inventory\Observers\CompanyObserver;
use Systems365\Inventory\Observers\ProductObserver;
use Systems365\Inventory\Observers\UOMObserver;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Filament\Resources\ProductResource\Support\ProductSchemaRegistry;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\SequenceService;
use Systems365\TableViews\Filament\Components\PresetView;

class InventoryServiceProvider extends PackageServiceProvider
{
    public static string $name = 'inventories';

    public static string $viewNamespace = 'inventories';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('api')
            ->hasMigrations([
                '2025_01_06_072032_create_inventories_tags_table',
                '2025_01_06_072130_create_inventories_warehouses_table',
                '2025_01_06_072135_create_inventories_storage_categories_table',
                '2025_01_06_072224_create_inventories_locations_table',
                '2025_01_06_072349_create_inventories_operation_types_table',
                '2025_01_06_072353_create_inventories_routes_table',
                '2025_01_06_072356_create_inventories_rules_table',
                '2025_01_06_143103_create_inventories_route_warehouses_table',
                '2025_01_07_083342_add_relationship_to_inventories_warehouses_table',
                '2025_01_07_095737_create_inventories_warehouse_resupplies_table',
                '2025_01_07_145741_create_inventories_package_types_table',
                '2025_01_07_145741_create_inventories_packages_table',
                '2025_01_10_091035_alter_products_products_table',
                '2025_01_10_095946_create_inventories_category_routes_table',
                '2025_01_10_095946_create_inventories_product_routes_table',
                '2025_01_10_102716_add_package_type_id_column_in_products_packagings_table',
                '2025_01_10_111734_create_inventories_storage_category_capacities_table',
                '2025_01_13_061029_create_inventories_route_packagings_table',
                '2025_01_14_092601_create_inventories_lots_table',
                '2025_01_14_113233_create_inventories_product_quantities_table',
                '2025_01_14_113235_create_inventories_product_quantity_relocations_table',
                '2025_01_14_133233_create_inventories_operations_table',
                '2025_01_14_133245_create_inventories_package_levels_table',
                '2025_01_14_133246_create_inventories_package_destinations_table',
                '2025_01_14_133250_create_inventories_scraps_table',
                '2025_01_14_133255_create_inventories_scrap_tags_table',
                '2025_01_14_133260_create_inventories_moves_table',
                '2025_01_14_133266_create_inventories_move_destinations_table',
                '2025_01_15_095753_create_inventories_move_lines_table',
                '2025_03_13_074205_create_inventories_order_points_table',
                '2025_03_17_101755_add_inventories_columns_to_purchases_orders_table_from_inventories',
                '2025_03_17_101814_add_inventories_columns_to_purchases_order_lines_table_from_inventories',
                '2025_03_17_111610_add_purchases_columns_to_inventories_moves_table_from_inventories',
                '2025_03_17_115707_create_purchases_order_operations_table_from_inventories',
                '2025_03_19_100337_add_is_refund_column_in_inventories_moves_table',
                '2025_04_07_111609_add_sales_columns_to_inventories_operations_table_from_inventories',
                '2025_04_07_111610_add_sales_columns_to_inventories_moves_table_from_inventories',
                '2025_04_09_101755_add_inventories_columns_to_sales_orders_table_from_inventories',
                '2025_04_09_101814_add_inventories_columns_to_sales_order_lines_table_from_inventories',
                '2025_08_13_120000_alter_description_column_in_inventories_locations_table',
                '2026_03_17_055610_fix_corrupted_location_parent_paths',
                '2026_04_08_042911_create_procurement_groups_table',
                '2026_04_08_043248_add_procurement_group_id_inventories_operations_table',
                '2026_04_08_043311_add_procurement_group_id_inventories_moves_table',
                '2026_04_08_043411_add_procurement_group_id_column_in_sales_orders_table_from_inventories',
                '2026_04_08_043511_add_sale_order_id_column_in_inventories_procurement_groups_table_from_inventories',
                '2026_04_09_113843_add_procurement_group_id_column_in_inventories_rules_table',
                '2026_04_10_094203_add_price_unit_column_in_inventories_moves_table',
                '2026_04_16_074549_create_inventories_route_moves_table',
                '2026_04_22_115707_create_purchases_order_line_moves_table_from_inventories',
                '2026_04_23_043411_add_procurement_group_id_column_in_purchases_orders_table_from_inventories',
                '2026_04_23_043412_add_procurement_group_id_column_in_purchases_order_lines_table_from_inventories',
                '2026_05_14_092628_inventories_create_putaway_rules_table',
                '2026_05_15_103923_create_inventories_putaway_rule_package_types_table',
                '2026_06_22_104603_add_additional_column_in_inventories_moves_table',
                '2026_07_21_130000_provision_company_virtual_locations',
                '2026_08_03_130000_seed_inventories_sequences',
                '2026_12_01_000001_create_inventories_stock_valuation_tables',
                '2026_12_02_000001_add_price_difference_to_inventories_valuation_layers',
                '2026_12_02_000002_add_landed_cost_to_inventories_valuation_layers',
                '2026_12_02_000003_add_fifo_costing_to_inventories',
                '2026_12_02_000004_create_inventories_stock_counts_tables',
                '2026_12_02_000005_create_inventories_material_requests_tables',
                '2026_12_02_000006_create_inventories_pick_batches_tables',
                // CR-6 repair: companies onboarded before v1.18.36 (2026-12-03).
                '2026_12_03_000001_provision_locations_for_companies_without_them',
                // "Head office" warehouse for companies with Inventory (2026-12-04).
                '2026_12_04_000001_provision_head_office_warehouse_for_companies_with_inventory',
                // Lot quality state and the dispatch gate (plan 11 WF-2, 2026-12-14).
                '2026_12_14_000001_add_lot_quality_state_to_inventories',
                // Repair: warehouses made while working in another company (2026-12-20).
                '2026_12_20_000001_link_warehouses_made_from_another_company',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2025_01_17_094021_create_inventories_operation_settings',
                '2025_01_17_094023_create_inventories_traceability_settings',
                '2025_01_17_094024_create_inventories_warehouse_settings',
                '2025_01_17_094051_create_inventories_logistic_settings',
            ])
            ->runsSettings()
            ->hasSeeder('Systems365\\Inventory\\Database\Seeders\\DatabaseSeeder')
            ->hasDependencies([
                'products',
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->startWith(function (UninstallCommand $command) {
                    $tables = [
                        // Counts point at locations (restrict): clear them first.
                        'inventories_lot_quality_decisions',
                        'inventories_stock_count_lines',
                        'inventories_stock_counts',
                        'inventories_rules',
                        'inventories_operations',
                        'inventories_product_quantities',
                        'inventories_scraps',
                        'inventories_moves',
                        'inventories_move_lines',
                        'inventories_operation_types',
                        'inventories_warehouses',
                        'inventories_routes',
                        'inventories_locations',
                    ];

                    foreach ($tables as $table) {
                        if (! Schema::hasTable($table)) {
                            continue;
                        }

                        DB::table($table)->delete();
                    }
                });

                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Operation::class, Scrap::class]);

                    SequenceService::purge(['inventories.scrap', 'inventories.stock_count'], [OperationType::class]);
                });
            })
            ->hasCommands([Console\Commands\CreateCycleCounts::class])
            ->icon('inventories');
    }

    public function packageBooted(): void
    {
        $this->app->booted(function (): void {
            // Package boot may repeat after installation; register once per
            // application. Cycle counts by ABC class (I5-D2).
            if ($this->app->runningInConsole() && $this->app->bound(Schedule::class) && ! $this->app->bound('inventories.cycle-counts.scheduled')) {
                $this->app->instance('inventories.cycle-counts.scheduled', true);
                $this->app->make(Schedule::class)->command('inventories:cycle-counts')->dailyAt('07:00')->withoutOverlapping();
            }
        });

        // The Inventory card on the Overview (2026-11-13). Keyed: re-booting replaces it.
        DashboardCardRegistry::card(
            'inventory',
            fn (): bool  => Filament\OverviewCard::visible(),
            fn (): array => Filament\OverviewCard::data(),
            sort: 10,
        );

        $this->registerObservers();

        // Perpetual valuation (I1): a bill for stocked goods in a perpetual
        // company clears Stock Interim (Received). Assigning the closure is
        // idempotent, so a repeated boot is harmless.
        if (class_exists(\Systems365\Account\Models\Product::class)) {
            \Systems365\Account\Models\Product::$stockInputAccountUsing = fn ($product, ?int $companyId): ?int => app(Services\StockValuation::class)->stockInputAccountFor((int) $product->getKey(), $companyId);
        }

        $this->contributeProductSchema();

        $this->registerLivewireComponents();

        $this->contributeOverviewSection();

        $this->registerAppCapabilities();
    }

    /**
     * The mobile app's stock flags (`GET /me`): the policies the stock,
     * transfer and count API endpoints already authorize with. Keyed, so a
     * second boot replaces them.
     */
    protected function registerAppCapabilities(): void
    {
        $module = fn (int $companyId): bool => PluginEntitlement::enabledForCompany(static::$name, $companyId);

        // The app's Stock screen lists products, then their quantities: with
        // one permission it would open on a refusal.
        AppCapabilities::flag('inventory', fn (User $user, int $companyId): bool => $module($companyId)
            && $user->can('viewAny', InventoryProduct::class)
            && $user->can('viewAny', ProductQuantity::class));

        AppCapabilities::flag('transfers', fn (User $user, int $companyId): bool => $module($companyId)
            && ($user->can('viewAny', Receipt::class) || $user->can('viewAny', Delivery::class) || $user->can('viewAny', InternalTransfer::class)));

        // PATCH quantities/{id} (a pending count) authorizes create.
        AppCapabilities::flag('stock_count', fn (User $user, int $companyId): bool => $module($companyId)
            && $user->can('create', ProductQuantity::class));
    }

    /**
     * Inventory's cards on the combined Overview (user, 2026-11-11). The
     * Overview belongs to Invoices, which Inventory does not depend on, so this
     * contributes only when that registry is present; Inventory alone still
     * works. Keyed, so a second boot replaces rather than duplicates.
     */
    protected function contributeOverviewSection(): void
    {
        if (! class_exists(OverviewRegistry::class)) {
            return;
        }

        OverviewRegistry::register(
            'inventory',
            fn (): string => __('inventories::filament/widgets/inventory-headline.section'),
            [],
            fn (): array => [],
            fn (): bool  => Overview::canAccess(),
            sort: 40,
            headline: InventoryHeadlineWidget::class,
            // Deliveries ready to validate (plan 10, item 2).
            attention: fn (): array => InventoryHeadlineWidget::attention(),
        );
    }

    public function registerLivewireComponents(): void
    {
        Livewire::component('inventories-operation-type-card', OperationTypeCardWidget::class);
    }

    protected function registerObservers(): void
    {
        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        Company::observe(CompanyObserver::class);

        // A company given Inventory gets its "Head office" warehouse
        // (2026-12-04). Marked on the application, not a static flag: boot
        // repeats within one application, and a rebuilt test application
        // needs the listener again.
        if (! $this->app->bound('inventories.grants-listener')) {
            $this->app->instance('inventories.grants-listener', true);

            Event::listen(PluginEntitlementService::GRANTS_CHANGED_EVENT, [ProvisionWarehouseOnGrant::class, 'handle']);
        }

        UOM::observe(UOMObserver::class);

        Product::observe(ProductObserver::class);
    }

    /**
     * Registered once: schema registries are static and packageBooted() runs
     * more than once (install flow, test bootstrapper). Unguarded, the
     * product form carried the Inventory section about 100 times in a long
     * test run, and structure snapshots recorded it (found 2026-11-22, with
     * the same gap in AccountServiceProvider). Users never saw it.
     */
    protected static bool $productSchemaContributed = false;

    protected function contributeProductSchema(): void
    {
        if (static::$productSchemaContributed || ! Package::isPluginInstalled(static::$name)) {
            return;
        }

        static::$productSchemaContributed = true;

        ProductSchemaRegistry::form('left.inventory', fn () => InventoryProductSchema::formSection());

        ProductSchemaRegistry::infolist('left.inventory', fn () => InventoryProductSchema::infolistSection());

        ProductSchemaRegistry::table('columns', fn () => InventoryProductSchema::onHandColumn());

        ProductSchemaRegistry::table('columns', fn () => InventoryProductSchema::forecastedColumn());

        ProductSchemaRegistry::actions('header', fn () => UpdateQuantityAction::make());

        ProductSchemaRegistry::presetView(
            'storable_products',
            fn () => PresetView::make(__('inventories::filament/clusters/products/resources/product/pages/list-products.tabs.inventory-management'))
                ->icon('heroicon-s-clipboard-document-list')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_storable', true)),
        );

        ProductSchemaRegistry::eagerLoad(['routes', 'responsible']);

        Product::contributeFillable([
            'sale_delay',
            'tracking',
            'description_picking',
            'description_pickingout',
            'description_pickingin',
            'is_storable',
            'expiration_time',
            'use_time',
            'removal_time',
            'alert_time',
            'use_expiration_date',
            'requires_release',
            'responsible_id',
        ]);

        Product::contributeCasts([
            'tracking'            => ProductTracking::class,
            'use_expiration_date' => 'boolean',
            'requires_release'    => 'boolean',
            'is_storable'         => 'boolean',
        ]);

        Product::resolveRelationUsing('routes', fn (Product $product) => $product->belongsToMany(
            Route::class,
            'inventories_product_routes',
            'product_id',
            'route_id',
        ));

        Product::resolveRelationUsing('responsible', fn (Product $product) => $product->belongsTo(
            User::class,
            'responsible_id',
        ));

        Product::resolveRelationUsing('moveLines', fn (Product $product) => $product->is_configurable
            ? $product->hasMany(MoveLine::class)->orWhereIn('product_id', $product->variants()->pluck('id'))
            : $product->hasMany(MoveLine::class)
        );

        Product::resolveRelationUsing('moves', fn (Product $product) => $product->is_configurable
            ? $product->hasMany(Move::class)->orWhereIn('product_id', $product->variants()->pluck('id'))
            : $product->hasMany(Move::class)
        );

        Product::resolveRelationUsing('quantities', fn (Product $product) => $product->is_configurable
            ? $product->hasMany(ProductQuantity::class)->orWhereIn('product_id', $product->variants()->pluck('id'))
            : $product->hasMany(ProductQuantity::class)
        );
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(InventoryPlugin::make());
        });

        $loader = AliasLoader::getInstance();

        $loader->alias('inventory', InventoryFacade::class);

        $this->app->singleton('inventory', InventoryManager::class);

        $this->app->scoped(QuantityResolver::class);
    }
}
