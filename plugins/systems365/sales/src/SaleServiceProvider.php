<?php

namespace Systems365\Sale;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Systems365\Account\Events\InvoicesDeletedFromScreen;
use Systems365\Account\Events\MoveCancelled;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDeleted;
use Systems365\Account\Events\MoveDeleting;
use Systems365\Account\Events\MoveDrafted;
use Systems365\Account\Events\MovePaid;
use Systems365\Account\Events\MoveReversed;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Inventory\Events\OperationCanceled;
use Systems365\Inventory\Events\OperationDone;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Sale\Console\Commands\BackfillOrdersFromInvoices;
use Systems365\Sale\Console\Commands\RefreshOrderDeliveryStatus;
use Systems365\Sale\Console\Commands\SendDueBooksSync;
use Systems365\Sale\Console\Commands\ZohoCompare;
use Systems365\Sale\Console\Commands\ZohoImport;
use Systems365\Sale\Console\Commands\ZohoMap;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Filament\CompanyIntegrationRows;
use Systems365\Sale\Filament\InvoiceContributions;
use Systems365\Sale\Filament\Pages\SalesDashboard;
use Systems365\Sale\Filament\Widgets\SaleHeadlineWidget;
use Systems365\Sale\Listeners\ComputeSaleOrderFromMoveListener;
use Systems365\Sale\Listeners\ComputeSaleOrderListener;
use Systems365\Sale\Listeners\PromptCreditNoteAfterReturn;
use Systems365\Sale\Listeners\QueueBooksSyncListener;
use Systems365\Sale\Listeners\RecomputeOrdersOfDeletedInvoiceListener;
use Systems365\Sale\Listeners\SendSMSNotificationListener;
use Systems365\Sale\Listeners\SyncOrderFromInvoiceListener;
use Systems365\Sale\Livewire\QuotationSummary;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\Team;
use Systems365\Sale\Services\BooksSync\BooksSync;
use Systems365\Sale\Services\DeletedInvoiceOrders;
use Systems365\Support\Services\ScheduledWork;
use Systems365\Support\Services\SequenceService;

class SaleServiceProvider extends PackageServiceProvider
{
    public static string $name = 'sales';

    public static string $viewNamespace = 'sales';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['api'])
            ->hasMigrations([
                '2025_01_28_061110_create_sales_teams_table',
                '2025_01_28_074033_create_sales_team_members_table',
                '2025_01_28_102329_create_add_columns_to_product_categories_table',
                '2025_01_28_122700_create_sales_order_templates_table',
                '2025_02_05_053212_create_sales_orders_table',
                '2025_02_05_080609_create_sales_order_template_products_table',
                '2025_02_05_102851_create_sales_order_lines_table',
                '2025_03_05_073635_create_sales_order_options_table',
                '2025_03_05_124300_create_sales_order_line_taxes_table',
                '2025_03_05_124300_create_sales_tag_table',
                '2025_03_05_124400_create_sales_order_line_invoices_table',
                '2025_03_05_124400_create_sales_order_tags_table',
                '2025_03_06_133433_create_sales_advance_payment_invoices_table',
                '2025_03_06_133458_create_sales_advance_payment_invoice_order_sales_table',
                '2025_03_05_124400_create_sales_order_invoices_table',
                '2025_04_07_111609_add_sales_columns_to_inventories_operations_table_from_sales',
                '2025_04_07_111610_add_sales_columns_to_inventories_moves_table_from_sales',
                '2025_04_09_080746_add_delivery_status_column_in_sales_orders_table',
                '2025_04_09_101755_add_inventories_columns_to_sales_orders_table_from_sales',
                '2025_04_09_101814_add_inventories_columns_to_sales_order_lines_table_from_sales',
                '2026_03_11_095519_alter_sales_order_lines_table',
                '2026_03_11_103613_alter_sales_order_template_products_table',
                '2026_04_08_043411_add_procurement_group_id_column_in_sales_orders_table_from_sales',
                '2026_04_08_043511_add_sale_order_id_column_in_inventories_procurement_groups_table_from_sales',
                '2026_08_21_000000_drop_sale_source_from_sales_orders_table',
                '2026_08_03_130000_seed_sales_sequences',
                '2026_11_22_000001_create_sales_invoice_order_links_table',
                '2026_11_24_000001_add_currency_rate_source_to_sales_orders_table',
                '2026_11_25_000001_create_sales_zoho_import_records_table',
                '2026_11_26_000001_widen_sales_order_lines_name',
                '2026_11_26_000002_create_sales_zoho_import_runs_table',
                '2026_11_26_210000_add_outcome_to_sales_orders_table',
                '2026_12_01_000001_create_sales_product_forecasts_table',
                // Order rate kept to 12 decimals: weak company currencies (2026-12-04).
                '2026_12_04_000001_widen_sales_orders_currency_rate_precision',
                '2026_12_07_000001_create_sales_books_sync_tables',
                // Which price list priced the quotation or order (plan 09 PL-D8).
                '2026_12_14_000001_add_price_list_id_to_sales_orders',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2025_02_05_094022_create_sales_product_settings',
                '2025_02_05_094025_create_sales_price_settings',
                '2025_02_05_095000_create_sales_invoice_settings',
                '2025_02_05_095005_create_sales_quotation_and_order_settings',
                '2026_11_22_000002_add_goods_leave_on_invoice_to_sales_quotation_and_order_settings',
            ])
            ->runsSettings()
            ->hasCommands([
                BackfillOrdersFromInvoices::class,
                RefreshOrderDeliveryStatus::class,
                ZohoMap::class,
                ZohoImport::class,
                ZohoCompare::class,
                SendDueBooksSync::class,
            ])
            ->hasDependencies([
                'invoices',
                'payments',
            ])
            ->hasSeeder('Systems365\\Sale\\Database\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Order::class, Team::class]);

                    SequenceService::purge(['sales.order']);
                });
            })
            ->icon('sales');
    }

    public function packageBooted(): void
    {
        // Settings › Integrations lists this company connection (keyed: a
        // second boot replaces it).
        CompanyIntegrationRows::register();

        Livewire::component('quotation-summary', QuotationSummary::class);

        // The Sales section of the combined Overview dashboard (Invoices owns
        // the page; Sales depends on Invoices, so it contributes here).
        OverviewRegistry::register(
            'sales',
            fn (): string => __('invoices::filament/pages/overview.sections.sales'),
            SalesDashboard::sectionWidgets(),
            fn (): array => SalesDashboard::sectionFilterFields(),
            fn (): bool  => SalesDashboard::canAccess(),
            sort: 10,
            headline: SaleHeadlineWidget::class,
            attention: fn (): array => SaleHeadlineWidget::attention(),
            actions: fn (): array => SaleHeadlineWidget::actions(),
            // DB-4 layout (approved mockup, 2026-11-23).
            columns: 6,
            // DB-10 (user, 2026-12-13): one Overview tab with Purchases.
            group: OverviewRegistry::GROUP_SALES_PURCHASES,
            today: fn (Carbon $start, Carbon $end): array => ['sales' => SaleHeadlineWidget::revenueOver($start, $end)],
        );

        // Done and cancelled both change an order's delivery status (plan 10).
        Event::listen([OperationDone::class, OperationCanceled::class], ComputeSaleOrderListener::class);

        // UF-049b: a validated customer return of invoiced goods offers a
        // credit note (prompt only; the invoice's own dialog makes it).
        Event::listen(OperationDone::class, PromptCreditNoteAfterReturn::class);

        Event::listen(MovePaid::class, SendSMSNotificationListener::class);

        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class, MoveReversed::class],
            ComputeSaleOrderFromMoveListener::class,
        );

        // "Create sales order" on a customer invoice: made on confirm,
        // cancelled with the invoice (OrderFromInvoice).
        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class],
            SyncOrderFromInvoiceListener::class,
        );

        // An invoice made from an order, deleted: the order goes back to "To
        // invoice", and the delete confirmation may cancel it too
        // (production, 2026-11-25; DeletedInvoiceOrders). Safe if registered
        // twice: remembering and recomputing again change nothing, and an
        // order already cancelled is not cancelled again.
        Event::listen(
            [MoveDeleting::class, MoveDeleted::class, InvoicesDeletedFromScreen::class],
            RecomputeOrdersOfDeletedInvoiceListener::class,
        );

        // Zoho Books sync (plan 10): confirmed work goes to the outbox.
        // Safe if registered twice: the outbox holds one row per record.
        Event::listen(
            [MoveConfirmed::class, MoveCancelled::class, MoveDrafted::class, MoveDeleted::class],
            QueueBooksSyncListener::class,
        );
        Event::listen(['eloquent.saved: *', 'eloquent.deleted: *'], [QueueBooksSyncListener::class, 'model']);

        InvoiceContributions::register();
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(SalePlugin::make());
        });

        $loader = AliasLoader::getInstance();

        $loader->alias('sale', SaleOrderFacade::class);

        $this->app->singleton('sale', SaleManager::class);

        // Per request: links are read before an invoice is deleted and used
        // after it, and must never carry over to another request.
        $this->app->scoped(DeletedInvoiceOrders::class);

        // Per request: it remembers which companies are connected.
        $this->app->scoped(BooksSync::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            ScheduledWork::frequently($schedule->command('sales:books-sync-send'))
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name)
                    && ScheduledWork::waiting(fn (): bool => app(BooksSync::class)->companiesWithDueItems() !== []));
        });
    }
}
