<?php

namespace Systems365\Purchase;

use Filament\Panel;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Account\Events\MoveReversed;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Inventory\Events\OperationBackOrdered;
use Systems365\Inventory\Events\OperationDone;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Product\Models\Product;
use Systems365\Product\Models\ProductSupplier;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Filament\Admin\Pages\Purchases;
use Systems365\Purchase\Filament\Admin\Widgets\PurchaseHeadlineWidget;
use Systems365\Purchase\Filament\BillContributions;
use Systems365\Purchase\Filament\ExpenseContributions;
use Systems365\Purchase\Listeners\ComputePurchaseOrderFromMoveListener;
use Systems365\Purchase\Listeners\ComputePurchaseOrderListener;
use Systems365\Purchase\Listeners\ReverseLandedCostsListener;
use Systems365\Purchase\Listeners\SyncBillPriceDifferenceListener;
use Systems365\Purchase\Listeners\SyncOrderFromBillListener;
use Systems365\Purchase\Livewire\Customer\ListProducts;
use Systems365\Purchase\Livewire\OrderSummary;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\Requisition;
use Systems365\Purchase\Services\OrderWorkflow;
use Systems365\Purchase\Support\OrderApprovals;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\ApprovalInbox;
use Systems365\Support\Services\SequenceService;

class PurchaseServiceProvider extends PackageServiceProvider
{
    public static string $name = 'purchases';

    public static string $viewNamespace = 'purchases';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasRoute('web')
            ->hasRoute('api')
            ->hasTranslations()
            ->hasMigrations([
                '2025_02_11_101100_create_purchases_order_groups_table',
                '2025_02_11_101101_create_purchases_requisitions_table',
                '2025_02_11_101105_create_purchases_requisition_lines_table',
                '2025_02_11_101110_create_purchases_orders_table',
                '2025_02_11_101118_create_purchases_order_lines_table',
                '2025_02_11_135617_create_purchases_order_line_taxes_table',
                '2025_02_11_142937_create_purchases_order_account_moves_table',
                '2025_02_11_143351_alter_accounts_account_move_lines_table',
                '2025_03_17_101755_add_inventories_columns_to_purchases_orders_table_from_purchases',
                '2025_03_17_101814_add_inventories_columns_to_purchases_order_lines_table_from_purchases',
                '2025_03_17_111610_add_purchases_columns_to_inventories_moves_table_from_purchases',
                '2025_03_17_115707_create_purchases_order_operations_table_from_purchases',
                '2026_03_11_103115_alter_purchases_order_lines_table',
                '2026_03_13_181105_alter_purchases_orders_table',
                '2026_04_15_044345_add_destination_address_id_in_purchases_orders_table',
                '2026_04_22_115707_create_purchases_order_line_moves_table_from_purchases',
                '2026_04_23_043411_add_procurement_group_id_column_in_purchases_orders_table_from_purchases',
                '2026_04_23_043412_add_procurement_group_id_column_in_purchases_order_lines_table_from_purchases',
                '2026_08_03_130000_seed_purchases_sequences',
                '2026_11_30_000001_create_purchases_company_settings_table',
                '2026_12_02_000001_create_purchases_landed_costs_table',
                '2026_12_02_000002_add_expenses_and_allocations_to_purchases_landed_costs',
                // Order rate kept to 12 decimals: weak company currencies (2026-12-04).
                '2026_12_04_000001_widen_purchases_orders_currency_rate_precision',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2025_01_11_094022_create_purchases_order_settings',
                '2025_01_11_094022_create_purchases_product_settings',
            ])
            ->runsSettings()
            ->hasDependencies([
                'invoices',
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Order::class, Requisition::class]);

                    SequenceService::purge(['purchases.order', Requisition::BLANKET_ORDER_SEQUENCE, Requisition::PURCHASE_TEMPLATE_SEQUENCE]);
                });
            })
            ->icon('purchases');
    }

    public function packageBooted(): void
    {
        Livewire::component('order-summary', OrderSummary::class);

        // The purchase order and its goods on the vendor bill view (U111).
        BillContributions::register();

        // The mobile app's approvals (`GET /me`): who sees Confirm on an
        // order waiting for approval (ConfirmAction: OrderWorkflow::canApprove()),
        // with the order update permission and the Purchases module of
        // that company. Keyed: a second boot replaces it.
        AppCapabilities::approval('purchase_order', fn (User $user, int $companyId): bool => PurchasesAccess::enabledForCompany($companyId)
            && $user->can('update_purchase_purchase::order')
            && app(OrderWorkflow::class)->canApprove($user, $companyId));
        ApprovalInbox::register('purchase_order', OrderApprovals::class);

        // "Add to stock cost" on an expense: duty paid without a bill (I2).
        ExpenseContributions::register();

        // The Bills and Purchases tabs on every contact screen (unified
        // contacts, phase 3; user 2026-11-11) need these relations on every
        // contact model, so they go on the base one. Laravel resolves them up
        // the class chain. Named apart from "orders" and "accountMoves", which
        // other contact models use for other records.
        Partner::resolveRelationUsing(
            'purchaseOrders',
            fn ($partner) => $partner->hasMany(Order::class, 'partner_id'),
        );
        // Bills and vendor refunds only (UF-028, upstream dd55acdc3,
        // 2026-11-22). Unscoped, the Bills tab listed every journal document
        // of the contact, customer invoices included, to anyone allowed to
        // see bills.
        Partner::resolveRelationUsing(
            'vendorBills',
            fn ($partner) => $partner->hasMany(Move::class, 'partner_id')
                ->whereIn('move_type', [MoveType::IN_INVOICE, MoveType::IN_REFUND]),
        );

        // The Purchases section of the combined Overview dashboard (Invoices
        // owns the page; Purchases depends on Invoices, so it contributes).
        OverviewRegistry::register(
            'purchases',
            fn (): string => __('invoices::filament/pages/overview.sections.purchases'),
            Purchases::sectionWidgets(),
            fn (): array => Purchases::sectionFilterFields(),
            fn (): bool  => Purchases::canAccess(),
            sort: 20,
            headline: PurchaseHeadlineWidget::class,
            attention: fn (): array => PurchaseHeadlineWidget::attention(),
            actions: fn (): array => PurchaseHeadlineWidget::actions(),
            // DB-4 layout (approved mockup, 2026-11-23).
            columns: 6,
            // DB-10 (user, 2026-12-13): one Overview tab with Sales.
            group: OverviewRegistry::GROUP_SALES_PURCHASES,
        );

        Livewire::component('list-products', ListProducts::class);

        Event::listen([OperationDone::class, OperationBackOrdered::class], ComputePurchaseOrderListener::class);

        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class, MoveReversed::class],
            ComputePurchaseOrderFromMoveListener::class,
        );

        // A bill for stocked goods without a purchase order, in a company
        // that values stock as it moves: confirming it makes and receives an
        // order, so the goods reach stock value (OrderFromBill, I1).
        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class],
            SyncOrderFromBillListener::class,
        );

        // A bill that charges more or less than its receipt was valued at:
        // the difference goes into stock value (or Cost of Goods Sold for
        // goods already sold) instead of staying in Stock Interim. Registered
        // after the order-from-bill listener, so a bill that makes its own
        // order and receipt is compared once both exist.
        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class, OperationDone::class],
            SyncBillPriceDifferenceListener::class,
        );

        // A bill reset or cancelled takes its landed costs back (I2), or
        // stock value would keep freight and duty the books no longer carry.
        Event::listen([MoveCancelled::class, MoveDrafted::class], ReverseLandedCostsListener::class);

        $this->contributeProductSchema();
    }

    protected function contributeProductSchema(): void
    {
        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        Product::resolveRelationUsing('sellers', fn (Product $product) => $product->is_configurable
            ? $product->hasMany(ProductSupplier::class)->orWhereIn('product_id', $product->variants()->pluck('id'))
            : $product->hasMany(ProductSupplier::class));
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(PurchasePlugin::make());
        });

        $loader = AliasLoader::getInstance();

        $loader->alias('purchase_order', PurchaseOrderFacade::class);

        $this->app->singleton('purchase_order', PurchaseOrder::class);
    }
}
