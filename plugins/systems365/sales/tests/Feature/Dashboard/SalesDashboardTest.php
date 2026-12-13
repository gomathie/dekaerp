<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource as SaleProductResource;
use Systems365\Sale\Filament\Clusters\Reporting\Pages\SalesAnalysis;
use Systems365\Sale\Filament\Pages\SalesDashboard;
use Systems365\Sale\Filament\Widgets\MonthlySalesChart;
use Systems365\Sale\Filament\Widgets\OrderActivityWidget;
use Systems365\Sale\Filament\Widgets\QuotationOutcomeChart;
use Systems365\Sale\Filament\Widgets\RevenueByCategoryChart;
use Systems365\Sale\Filament\Widgets\SalesPersonPerformanceChart;
use Systems365\Sale\Filament\Widgets\SaleStatsOverview;
use Systems365\Sale\Filament\Widgets\TopCustomersTable;
use Systems365\Sale\Filament\Widgets\TopProductsTable;
use Systems365\Sale\Filament\Widgets\TopQuotationsTable;
use Systems365\Sale\Filament\Widgets\TopSalesOrdersTable;
use Systems365\Sale\Models\Order;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/DashboardWidgetGuardHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
});

function revokeSalesFor(Company $company): void
{
    $plugin = Plugin::query()->where('name', 'sales')->firstOrFail();

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->getKey())
        ->delete();

    PluginAccess::flush();
}

it('generates the permission name the sales dashboard checks', function (): void {
    // Every other test grants the name by hand, so a mismatch with what Shield
    // generates would pass here and leave the page unopenable in production.
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_sale_sales_dashboard');
});

it('opens the sales dashboard only with the permission and the Sales module', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);

    expect(SalesDashboard::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_dashboard']);

    expect(SalesDashboard::canAccess())->toBeTrue();

    revokeSalesFor($company);

    expect(SalesDashboard::canAccess())->toBeFalse();
});

it('hides the sales widgets once Sales is revoked for the company', function (): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();

    $widgetPermission = array_key_first(FilamentShield::getWidgets()[SaleStatsOverview::class]['permissions'] ?? []);

    expect($widgetPermission)->not->toBeNull();

    CompanyHelper::actingAsCompanyUser($company, [$widgetPermission]);

    expect(SaleStatsOverview::canView())->toBeTrue();

    revokeSalesFor($company);

    expect(SaleStatsOverview::canView())->toBeFalse();
});

it('reads only the current company’s confirmed orders', function (): void {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $user = CompanyHelper::actingAsCompanyUser($company, []);

    $own = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    // Another client's order is set up with nobody acting: the cross-company
    // write guard (UF-025) refuses this user creating it, as it should.
    $foreign = CompanyHelper::asNobody(fn () => SaleHelper::order(['company_id' => $otherCompany->getKey()]));

    Order::withoutGlobalScopes()->whereKey([$own->getKey(), $foreign->getKey()])->update([
        'state'      => OrderState::SALE->value,
        'date_order' => now(),
    ]);

    $widget = new SaleStatsOverview;
    $widget->pageFilters = [];

    $ids = (fn () => $this->saleOrders()->pluck('id')->all())->call($widget);

    expect($ids)->toContain($own->getKey())
        ->not->toContain($foreign->getKey());
});

/**
 * DB-3 (2026-11-22): an empty top-quotations list offers "Create a
 * quotation", only to someone who may create one.
 */
it('offers the next step on an empty list only to users who may take it', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, ['create_sale_quotation', 'view_any_sale_quotation']);
    $widget = new TopQuotationsTable;
    $allowed = $widget->table(Table::make($widget));

    CompanyHelper::actingAsCompanyUser($company, []);
    $widget = new TopQuotationsTable;
    $refused = $widget->table(Table::make($widget));

    expect($allowed->getEmptyStateHeading())->toBe(__('support::filament/dashboard.empty-table'))
        ->and($allowed->getEmptyStateActions())->toHaveCount(1)
        ->and($refused->getEmptyStateActions())->toHaveCount(0);
});

/**
 * DB-9 (2026-11-24): the customer and product lists open their whole list,
 * and only for someone who may open it. The panel's resource answers, not a
 * permission name here, so the test follows whichever policy the resource
 * resolves.
 */
it('offers "View all" on the customer and product lists only to who may open them', function (): void {
    FilamentHelper::bootAdminPanel();
    $company = Company::factory()->create();

    $headerActions = function (string $widgetClass): array {
        $widget = new $widgetClass;
        $widget->pageFilters = [];

        return array_map(fn ($action): ?string => $action->getName(), array_values($widget->table(Table::make($widget))->getHeaderActions()));
    };

    CompanyHelper::actingAsCompanyUser($company, ['view_any_sale_customer', 'view_any_partner_partner', 'view_any_sale_product', 'view_any_product_product']);

    expect(CustomerResource::canViewAny())->toBeTrue()
        ->and(SaleProductResource::canViewAny())->toBeTrue()
        ->and($headerActions(TopCustomersTable::class))->toContain('dashboardViewAll')
        ->and($headerActions(TopProductsTable::class))->toContain('dashboardViewAll');

    CompanyHelper::actingAsCompanyUser($company, []);

    expect($headerActions(TopCustomersTable::class))->not->toContain('dashboardViewAll')
        ->and($headerActions(TopProductsTable::class))->not->toContain('dashboardViewAll');
});

/**
 * DB-7 (2026-11-22): top quotations rank by company-currency value. A USD
 * quotation of 100 at 15.5 (1,550 local) outranks a local one of 500, which
 * the old own-currency sort placed first.
 */
it('ranks top quotations by their value in the company currency', function (): void {
    // Why: CompanyFactory picks a random currency, so one run in three the
    // company shared the "USD" order's currency, it was read 1:1 and the
    // test failed. Pin a company currency different from the foreign order's.
    $foreignCurrencyId = SaleHelper::currency()->getKey();
    $company = Company::factory()->create([
        'currency_id' => Currency::query()->whereKeyNot($foreignCurrencyId)->value('id'),
    ]);
    $user = CompanyHelper::actingAsCompanyUser($company, []);

    $usd = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    $local = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);

    Order::withoutGlobalScopes()->whereKey($usd->getKey())->update(['state' => OrderState::DRAFT->value, 'date_order' => now(), 'amount_total' => 100, 'currency_id' => $foreignCurrencyId, 'currency_rate' => round(1 / 15.5, 6)]);
    Order::withoutGlobalScopes()->whereKey($local->getKey())->update(['state' => OrderState::DRAFT->value, 'date_order' => now(), 'amount_total' => 500, 'currency_id' => $company->currency_id, 'currency_rate' => 1]);

    $widget = new TopQuotationsTable;
    $widget->pageFilters = [];

    $rows = (fn () => $this->getTableQuery()->get())->call($widget);

    // Loaded models keep the quotation's own id and name, not the joined company's.
    expect(array_slice($rows->modelKeys(), 0, 2))->toBe([$usd->getKey(), $local->getKey()])
        ->and($rows->first()->name)->toBe($usd->refresh()->name);
});

/**
 * DB-8 (user, 2026-11-19): TRACE365 invoices without a sales order, so
 * revenue read from orders showed nothing. Revenue is posted customer
 * invoices less credit notes, in company currency, for this company only.
 */
it('counts invoices made without an order as sales revenue', function (): void {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);

    $move = fn (int $companyId, string $type, string $state, float $signed) => DB::table('accounts_account_moves')->insert([
        'company_id'          => $companyId,
        'move_type'           => $type,
        'state'               => $state,
        'date'                => now()->toDateString(),
        'invoice_date'        => now()->toDateString(),
        'amount_total_signed' => $signed,
        // The test user's own rows: Move keeps its ownership scope.
        'creator_id'          => auth()->id(),
        'created_at'          => now(),
        'updated_at'          => now(),
    ]);

    $move($company->getKey(), 'out_invoice', 'posted', 300);
    $move($company->getKey(), 'out_invoice', 'posted', 200);
    $move($company->getKey(), 'out_refund', 'posted', -50);
    $move($company->getKey(), 'out_invoice', 'draft', 999);
    $move($company->getKey(), 'in_invoice', 'posted', -400);
    $move($otherCompany->getKey(), 'out_invoice', 'posted', 700);

    $widget = new SaleStatsOverview;
    $widget->pageFilters = ['startDate' => now()->startOfMonth()->toDateString(), 'endDate' => now()->toDateString()];

    expect((fn (): float => $this->invoicedRevenue())->call($widget))->toBe(450.0);

    // Sentry DEKAERP-1X: the daily revenue chart failed on PostgreSQL.
    $series = (fn (): array => $this->invoicedRevenueSeries(now()->startOfDay(), now()->endOfDay()))->call($widget);

    expect($series)->toBe([450.0]);

    expect(fn () => (fn (): array => $this->getStats())->call($widget))->not->toThrow(Throwable::class);
});

/**
 * User, 2026-11-20 (hotfix): products, categories, customers, salespersons
 * and the monthly chart read confirmed orders only, so a sale invoiced
 * without an order showed nowhere. They now add such invoices, and leave
 * out an invoice made from an order, whose order is counted already.
 */
it('counts products of invoices made without an order, once', function (): void {
    // SaleHelper::product() fills Inventory's is_storable column.
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, []);

    $product = SaleHelper::product(['company_id' => $company->getKey()]);
    $partner = SaleHelper::partner();
    $currencyId = SaleHelper::currency()->getKey();

    $invoice = function (float $amount, float $qty) use ($company, $product, $partner, $currencyId, $user): int {
        $moveId = DB::table('accounts_account_moves')->insertGetId([
            'company_id'          => $company->getKey(),
            'partner_id'          => $partner->getKey(),
            'invoice_user_id'     => $user->getKey(),
            'move_type'           => 'out_invoice',
            'state'               => 'posted',
            'date'                => now()->toDateString(),
            'invoice_date'        => now()->toDateString(),
            'amount_total'        => $amount,
            'amount_total_signed' => $amount,
            'creator_id'          => $user->getKey(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        DB::table('accounts_account_move_lines')->insert([
            'move_id'      => $moveId,
            'company_id'   => $company->getKey(),
            'currency_id'  => $currencyId,
            'product_id'   => $product->getKey(),
            'display_type' => 'product',
            'quantity'     => $qty,
            'price_total'  => $amount,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return $moveId;
    };

    $invoice(120, 2);

    // An invoice made from an order: its order is what counts, not this.
    $fromOrder = $invoice(500, 5);
    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    DB::table('sales_order_invoices')->insert(['order_id' => $order->getKey(), 'move_id' => $fromOrder]);

    $filters = ['startDate' => now()->startOfMonth()->toDateString(), 'endDate' => now()->endOfMonth()->toDateString()];

    $products = new TopProductsTable;
    $products->pageFilters = $filters;
    $row = (fn () => $this->getTableQuery()->get())->call($products)->firstWhere('id', $product->getKey());

    expect((float) $row?->revenue)->toBe(120.0)
        ->and((float) $row?->quantity)->toBe(2.0);

    $customers = new TopCustomersTable;
    $customers->pageFilters = $filters;
    $customer = (fn () => $this->getTableQuery()->get())->call($customers)->firstWhere('id', $partner->getKey());

    expect((float) $customer?->revenue)->toBe(120.0);

    $monthly = new MonthlySalesChart;
    $monthly->pageFilters = $filters;

    // Changed 2026-11-23 (DB-2): the monthly chart is invoiced revenue, the
    // Revenue figure spread over months, so the invoice made from the order
    // counts there too (120 + 500). Products, customers and salespeople
    // below still count the sale once through its order.
    expect(array_sum((fn (): array => $this->getData())->call($monthly)['datasets'][0]['data']))->toBe(620.0);

    $categories = new RevenueByCategoryChart;
    $categories->pageFilters = $filters;

    expect(array_sum((fn (): array => $this->resolveChartData())->call($categories)['data']))->toBe(120.0);

    $people = new SalesPersonPerformanceChart;
    $people->pageFilters = $filters;

    expect((fn (): array => $this->getData())->call($people)['datasets'][0]['data'])->toBe([120.0]);

    // The direct invoice is a sale: counted, and listed among the top sales.
    // Changed 2026-11-25 (user decision, TRACE365): the count is invoiced
    // sales, so the posted invoice made from the order counts too, once as
    // its order's sale: 2 (it was 1, the order being only a quotation).
    $stats = new SaleStatsOverview;
    $stats->pageFilters = $filters;

    expect((fn (): int => $this->salesCount())->call($stats))->toBe(2);

    $top = new TopSalesOrdersTable;
    $top->pageFilters = $filters;

    expect((fn () => $this->getTableQuery()->get())->call($top)->pluck('amount_total')->map(fn ($amount): float => (float) $amount)->all())
        ->toBe([120.0]);

    // Sales analysis lists it as a sale, and not the invoice made from an order.
    $rows = SalesAnalysis::rowsQuery()->get();

    expect($rows->where('id', '<', 0)->pluck('amount_total')->map(fn ($amount): float => (float) $amount)->all())->toBe([120.0]);
});

it('lists only the current company’s members as salespersons', function (): void {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $member = CompanyHelper::actingAsCompanyUser($company, []);

    $outsider = User::factory()->create();
    $outsider->allowedCompanies()->sync([$otherCompany->getKey()]);

    $options = (fn (): array => static::companyMemberOptions())->bindTo(null, SalesDashboard::class)();

    expect($options)->toHaveKey($member->getKey())
        ->not->toHaveKey($outsider->getKey());
});

/**
 * DB-4 (approved mockup, 2026-11-23): the Sales tab's third breakdown says
 * what became of the period's quotations. It has no permission of its own:
 * it opens for whoever may see "Top quotations", and for nobody else.
 */
it('says what became of the period\'s quotations, for whoever may see top quotations', function (): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, []);

    foreach ([OrderState::SALE, OrderState::SALE, OrderState::DRAFT, OrderState::SENT, OrderState::CANCEL] as $state) {
        $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
        Order::withoutGlobalScopes()->whereKey($order->getKey())->update(['state' => $state->value, 'date_order' => now()]);
    }

    $old = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    Order::withoutGlobalScopes()->whereKey($old->getKey())->update(['state' => OrderState::SALE->value, 'date_order' => now()->subYears(2)]);

    $widget = new QuotationOutcomeChart;
    $widget->pageFilters = [];

    expect($widget->outcomes())->toBe(['won' => 2, 'open' => 2, 'cancelled' => 1])
        ->and(QuotationOutcomeChart::canView())->toBeFalse();

    $permission = array_key_first(FilamentShield::getWidgets()[TopQuotationsTable::class]['permissions'] ?? []);
    CompanyHelper::actingAsCompanyUser($company, [$permission]);

    expect(QuotationOutcomeChart::canView())->toBeTrue();
});

/**
 * DB-2 (2026-11-23): the monthly chart is the Revenue figure spread over
 * months, net of credit notes. It used to add confirmed orders, so an order
 * not yet invoiced showed in the chart but not in the figure above it.
 * The chart also carries the compared period's same months (DB-4).
 */
it('draws the monthly chart from the same invoiced revenue as the revenue figure', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, []);

    $move = fn (string $type, float $signed, string $date) => DB::table('accounts_account_moves')->insert([
        'company_id'          => $company->getKey(),
        'move_type'           => $type,
        'state'               => 'posted',
        'date'                => $date,
        'invoice_date'        => $date,
        'amount_total_signed' => $signed,
        'creator_id'          => auth()->id(),
        'created_at'          => now(),
        'updated_at'          => now(),
    ]);

    $move('out_invoice', 300, '2026-03-10');
    $move('out_invoice', 200, '2026-11-02');
    $move('out_refund', -50, '2026-11-05');
    $move('out_invoice', 80, '2025-03-15');

    // Confirmed but never invoiced: not revenue, in neither place.
    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    Order::withoutGlobalScopes()->whereKey($order->getKey())->update(['state' => OrderState::SALE->value, 'date_order' => '2026-06-01', 'amount_total' => 999, 'currency_rate' => 1]);

    $chart = new MonthlySalesChart;
    $chart->pageFilters = [];
    $data = (fn (): array => $this->getData())->call($chart);

    $stats = new SaleStatsOverview;
    $stats->pageFilters = [];

    expect($data['labels'])->toHaveCount(11)
        ->and(array_sum($data['datasets'][0]['data']))->toBe((fn (): float => $this->invoicedRevenue())->call($stats))
        ->and(array_sum($data['datasets'][0]['data']))->toBe(450.0)
        ->and($data['datasets'][0]['data'][2])->toBe(300.0)
        ->and($data['datasets'][1]['data'][2])->toBe(80.0);

    // DB-9 (2026-11-24): the switch regroups the same total.
    $chart->filter = 'year';
    $yearly = (fn (): array => $this->getData())->call($chart);

    expect($yearly['labels'])->toBe([now()->format('Y')])
        ->and($yearly['datasets'][0]['data'])->toBe([450.0])
        ->and($yearly['datasets'][1]['data'])->toBe([80.0]);
});

it('keeps historical company totals and excludes foreign invoices without a stored rate', function (): void {
    $baseCurrency = Currency::factory()->create(['name' => 'XDB']);
    $foreignCurrency = Currency::factory()->create(['name' => 'XDF']);
    $company = Company::factory()->create(['currency_id' => $baseCurrency->getKey()]);

    CompanyHelper::actingAsCompanyUser($company, []);

    $insertInvoice = function (Currency $currency, float $signedAmount, ?float $rate) use ($company): void {
        DB::table('accounts_account_moves')->insert([
            'company_id'           => $company->getKey(),
            'currency_id'          => $currency->getKey(),
            'invoice_currency_rate'=> $rate,
            'move_type'            => 'out_invoice',
            'state'                => 'posted',
            'date'                 => now()->toDateString(),
            'invoice_date'         => now()->toDateString(),
            'amount_total_signed'  => $signedAmount,
            'amount_total'         => $signedAmount,
            'creator_id'           => auth()->id(),
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);
    };

    $insertInvoice($baseCurrency, 100, null);
    $insertInvoice($foreignCurrency, 40, 2);
    $insertInvoice($foreignCurrency, 900, null);

    $widget = new SaleStatsOverview;
    $widget->pageFilters = [];
    $revenue = (fn (): float => $this->invoicedRevenue())->call($widget);
    $missingCurrencies = DashboardCurrency::missingRateCurrencies(
        (fn () => $this->invoicedSales())->call($widget),
        'accounts_account_moves',
        'invoice_currency_rate',
    );

    expect($revenue)->toBe(140.0)
        ->and($missingCurrencies)->toBe(['XDF']);

    DB::table('accounts_account_moves')->where('company_id', $company->getKey())->delete();
    $insertInvoice($foreignCurrency, 900, null);
    $unavailableStats = (fn (): array => $this->getStats())->call($widget);

    expect((string) $unavailableStats[2]->getValue())->toBe('—')
        ->and((string) $unavailableStats[2]->getDescription())->toContain('XDF');
});

/**
 * Dashboard plan DB-3 (2026-11-23): every widget this dashboard lists is
 * absent without its permission or once the module is off, and present with
 * both. A widget added without its guard fails here.
 */
it('shows every sales dashboard widget only with its permission and the module', function (): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();

    // Order activity borrows the Key Metrics permission (DB-9).
    $borrowed = array_keys(FilamentShield::getWidgets()[SaleStatsOverview::class]['permissions'] ?? []);

    expect(DashboardWidgetGuardHelper::visibility(SalesDashboard::sectionWidgets(), 'sales', $company, $borrowed))
        ->toBe(DashboardWidgetGuardHelper::guarded(SalesDashboard::sectionWidgets()));
});

/**
 * DB-9 (2026-11-24): the order activity tiles split the period's confirmed
 * orders by delivery and invoicing. Quotations and another company's orders
 * are not counted, and each tile opens the order list on its own view.
 */
it('splits the period orders into to deliver, delivered, to invoice and invoiced', function (): void {
    $company = Company::factory()->create();
    $other = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['view_any_sale_order']);
    $user->forceFill(['resource_permission' => 'global'])->saveQuietly();

    $order = function (Company $owner, string $state, string $delivery, string $invoice) use ($user, $company): void {
        // Another client's order is set up with nobody acting: the
        // cross-company write guard (UF-025) refuses this user creating it.
        $created = $owner->is($company)
            ? SaleHelper::order(['company_id' => $owner->getKey(), 'user_id' => $user->getKey()])
            : CompanyHelper::asNobody(fn () => SaleHelper::order(['company_id' => $owner->getKey()]));

        Order::withoutGlobalScopes()->whereKey($created->getKey())->update([
            'state'           => $state,
            'date_order'      => now()->toDateString(),
            'delivery_status' => $delivery,
            'invoice_status'  => $invoice,
        ]);
    };

    $order($company, OrderState::SALE->value, 'pending', 'to_invoice');
    $order($company, OrderState::SALE->value, 'partial', 'to_invoice');
    $order($company, OrderState::SALE->value, 'full', 'invoiced');
    $order($company, OrderState::SALE->value, 'full', 'invoiced');
    $order($company, OrderState::DRAFT->value, 'pending', 'to_invoice');
    $order($other, OrderState::SALE->value, 'pending', 'to_invoice');

    $widget = new OrderActivityWidget;
    $widget->pageFilters = [];
    $stats = (fn (): array => $this->getStats())->call($widget);

    expect(array_map(fn ($stat): string => (string) $stat->getValue(), $stats))->toBe(['2', '2', '2', '2'])
        ->and((string) $stats[0]->getDescription())->toBe(__('sales::filament/widgets/sales-dashboard.order-activity.share', ['percent' => 50, 'total' => '4']));

    foreach (['to_deliver', 'delivered', 'to_invoice', 'invoiced'] as $index => $view) {
        expect((string) $stats[$index]->getUrl())->toContain('activeTableView='.$view);
    }
});

/**
 * Plan #9 R-5 (user, 2026-11-25: "count, no stock"): an invoice line without
 * a product counts once in every figure. It never reaches an order line, so
 * the figures add it from its invoice even when an order goes with that
 * invoice; the order's own total leaves it out.
 */
it('counts invoice lines without a product once, under No product', function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, []);

    $product = SaleHelper::product(['company_id' => $company->getKey()]);
    $partner = SaleHelper::partner();
    $currencyId = SaleHelper::currency()->getKey();

    $invoice = function (array $lines) use ($company, $partner, $currencyId, $user): int {
        $total = array_sum(array_column($lines, 1));

        $moveId = DB::table('accounts_account_moves')->insertGetId([
            'company_id'          => $company->getKey(),
            'partner_id'          => $partner->getKey(),
            'invoice_user_id'     => $user->getKey(),
            'move_type'           => 'out_invoice',
            'state'               => 'posted',
            'date'                => now()->toDateString(),
            'invoice_date'        => now()->toDateString(),
            'amount_total'        => $total,
            'amount_total_signed' => $total,
            'creator_id'          => $user->getKey(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        foreach ($lines as [$productId, $amount]) {
            DB::table('accounts_account_move_lines')->insert([
                'move_id'      => $moveId,
                'company_id'   => $company->getKey(),
                'currency_id'  => $currencyId,
                'product_id'   => $productId,
                'display_type' => 'product',
                'quantity'     => 1,
                'price_total'  => $amount,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        return $moveId;
    };

    $invoice([[$product->getKey(), 80], [null, 30]]);

    $fromOrder = $invoice([[$product->getKey(), 500], [null, 45]]);
    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    DB::table('sales_order_invoices')->insert(['order_id' => $order->getKey(), 'move_id' => $fromOrder]);

    $filters = ['startDate' => now()->startOfMonth()->toDateString(), 'endDate' => now()->endOfMonth()->toDateString()];

    $products = new TopProductsTable;
    $products->pageFilters = $filters;
    $rows = (fn () => $this->getTableQuery()->get())->call($products);

    expect((float) $rows->firstWhere('id', 0)?->revenue)->toBe(75.0)
        ->and($rows->firstWhere('id', 0)?->name)->toBeNull()
        ->and((float) $rows->firstWhere('id', $product->getKey())?->revenue)->toBe(80.0);

    $customers = new TopCustomersTable;
    $customers->pageFilters = $filters;
    $customer = (fn () => $this->getTableQuery()->get())->call($customers)->firstWhere('id', $partner->getKey());

    // The direct invoice whole (110), plus the order invoice's line without
    // a product (45); that invoice's product line is its order's.
    expect((float) $customer?->revenue)->toBe(155.0)
        ->and((int) $customer?->orders_count)->toBe(1);

    $people = new SalesPersonPerformanceChart;
    $people->pageFilters = $filters;

    expect((fn (): array => $this->getData())->call($people)['datasets'][0]['data'])->toBe([155.0]);

    $categories = new RevenueByCategoryChart;
    $categories->pageFilters = $filters;

    expect(array_sum((fn (): array => $this->resolveChartData())->call($categories)['data']))->toBe(155.0);

    // Revenue reads whole posted invoices: each line once already.
    $stats = new SaleStatsOverview;
    $stats->pageFilters = $filters;

    expect((fn (): float => $this->invoicedRevenue())->call($stats))->toBe(655.0);
});
