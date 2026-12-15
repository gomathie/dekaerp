<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Filament\Clusters\Reporting\Pages\SalesByProduct;
use Systems365\Sale\Models\ProductForecast;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * Sales by product (reports plan R2, 2026-11-13): the permission it checks
 * is the one Shield generates, it needs that permission, and it renders
 * (the line query, groups and SQL totals run).
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    PluginAccess::flush();
});

it('generates the permission name sales by product checks', function (): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_sale_sales_by_product');
});

it('opens only with the permission, and renders', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);
    expect(SalesByProduct::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);
    expect(SalesByProduct::canAccess())->toBeTrue();

    FilamentHelper::bootAdminPanel();
    Livewire::test(SalesByProduct::class)->call('showReport')->assertOk();
});

/**
 * User, 2026-11-20 (hotfix): lines of invoices made without an order are
 * listed with the order lines; an invoice made from an order is not, since
 * its order line is already there.
 */
it('lists lines of invoices made without an order, and not order invoices twice', function (): void {
    // SaleHelper::product() fills Inventory's is_storable column.
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    $product = SaleHelper::product(['company_id' => $company->getKey()]);
    $partner = SaleHelper::partner();
    $currencyId = SaleHelper::currency()->getKey();

    $invoice = function (string $name, float $amount, float $qty) use ($company, $product, $partner, $currencyId, $user): int {
        $moveId = DB::table('accounts_account_moves')->insertGetId([
            'company_id'          => $company->getKey(),
            'partner_id'          => $partner->getKey(),
            'name'                => $name,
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
            'move_id'        => $moveId,
            'company_id'     => $company->getKey(),
            'currency_id'    => $currencyId,
            'product_id'     => $product->getKey(),
            'display_type'   => 'product',
            'quantity'       => $qty,
            'price_subtotal' => $amount,
            'price_total'    => $amount,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return $moveId;
    };

    $invoice('INV/DIRECT/1', 80, 4);

    $fromOrder = $invoice('INV/FROM-ORDER/1', 500, 5);
    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    DB::table('sales_order_invoices')->insert(['order_id' => $order->getKey(), 'move_id' => $fromOrder]);

    $rows = SalesByProduct::rowsQuery()->get();

    expect($rows->pluck('document')->all())->toContain('INV/DIRECT/1')
        ->not->toContain('INV/FROM-ORDER/1')
        ->and((float) $rows->firstWhere('document', 'INV/DIRECT/1')->untaxed)->toBe(80.0)
        ->and((float) $rows->firstWhere('document', 'INV/DIRECT/1')->quantity)->toBe(4.0);

    FilamentHelper::bootAdminPanel();
    // User, 2026-12-01: a report runs only when asked. Opening the page shows
    // no rows, no summary and no export until Show report is pressed.
    $opened = Livewire::test(SalesByProduct::class)
        ->assertOk()
        ->assertDontSee('INV/DIRECT/1')
        ->assertSee(__('support::report-pdf.on-demand.heading'));

    expect($opened->instance()->getFilteredTableQuery()->count())->toBe(0)
        ->and($opened->instance()->stockSummary())->toBe([]);

    $opened->call('showReport')->assertSee('INV/DIRECT/1');

    expect($opened->instance()->getFilteredTableQuery()->count())->toBeGreaterThan(0);
});

/**
 * Plan #9 R-5 (user, 2026-11-25: "count, no stock"): an invoice line without
 * a product is listed once, under "No product". It never reaches an order
 * line, so it is listed from its invoice even when an order goes with that
 * invoice, whose product lines stay out.
 */
it('lists invoice lines without a product once, under No product', function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    $product = SaleHelper::product(['company_id' => $company->getKey()]);
    $partner = SaleHelper::partner();
    $currencyId = SaleHelper::currency()->getKey();

    $invoice = function (string $name, array $lines) use ($company, $partner, $currencyId, $user): int {
        $moveId = DB::table('accounts_account_moves')->insertGetId([
            'company_id'          => $company->getKey(),
            'partner_id'          => $partner->getKey(),
            'name'                => $name,
            'move_type'           => 'out_invoice',
            'state'               => 'posted',
            'date'                => now()->toDateString(),
            'invoice_date'        => now()->toDateString(),
            'amount_total'        => array_sum(array_column($lines, 1)),
            'amount_total_signed' => array_sum(array_column($lines, 1)),
            'creator_id'          => $user->getKey(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        foreach ($lines as [$productId, $amount]) {
            DB::table('accounts_account_move_lines')->insert([
                'move_id'        => $moveId,
                'company_id'     => $company->getKey(),
                'currency_id'    => $currencyId,
                'product_id'     => $productId,
                'name'           => $productId ? null : 'Site survey',
                'display_type'   => 'product',
                'quantity'       => 1,
                'price_subtotal' => $amount,
                'price_total'    => $amount,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        }

        return $moveId;
    };

    $invoice('INV/DIRECT/2', [[$product->getKey(), 80], [null, 30]]);

    $fromOrder = $invoice('INV/FROM-ORDER/2', [[$product->getKey(), 500], [null, 45]]);
    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    DB::table('sales_order_invoices')->insert(['order_id' => $order->getKey(), 'move_id' => $fromOrder]);

    $rows = SalesByProduct::rowsQuery()->get();
    $noProduct = __('sales::filament/clusters/reporting.by-product.columns.none');

    $unnamed = $rows->where('product_name', $noProduct);

    expect($unnamed->pluck('untaxed')->map(fn ($amount): float => (float) $amount)->sort()->values()->all())->toBe([30.0, 45.0])
        ->and($unnamed->pluck('document')->sort()->values()->all())->toBe(['INV/DIRECT/2', 'INV/FROM-ORDER/2'])
        // The order's invoice adds only its line without a product.
        ->and($rows->where('document', 'INV/FROM-ORDER/2')->count())->toBe(1)
        ->and($rows->where('document', 'INV/DIRECT/2')->count())->toBe(2);

    FilamentHelper::bootAdminPanel();
    Livewire::test(SalesByProduct::class)->call('showReport')->assertOk()->assertSee($noProduct);
});

/**
 * TRACE365 sales sheet (2026-12-01): each row carries the SKU, the
 * customer's country and its month (for the Month grouping), and the page
 * adds, per product sold, the stock on hand, a suggested forecast (the
 * average sold per month over the last three full months, rounded up) and
 * the company's own forecast, typed through Set forecast, which starts at
 * the suggestion. The PDF prints that summary as a second table.
 */
it('shows the sku, country, month, stock on hand, suggested and own forecast', function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    $product = SaleHelper::product(['company_id' => $company->getKey(), 'reference' => 'TRKG22', 'name' => 'KG22 GPS Tracker']);
    $partner = SaleHelper::partner();
    $countryId = DB::table('countries')->value('id');
    DB::table('partners_partners')->where('id', $partner->getKey())->update(['country_id' => $countryId]);
    $countryName = DB::table('countries')->where('id', $countryId)->value('name');
    $currencyId = SaleHelper::currency()->getKey();

    $lastMonth = now()->startOfMonth()->subMonth()->addDays(4);

    $moveId = DB::table('accounts_account_moves')->insertGetId([
        'company_id'          => $company->getKey(),
        'partner_id'          => $partner->getKey(),
        'name'                => 'INV/TRACE/1',
        'move_type'           => 'out_invoice',
        'state'               => 'posted',
        'date'                => $lastMonth->toDateString(),
        'invoice_date'        => $lastMonth->toDateString(),
        'amount_total'        => 337.5,
        'amount_total_signed' => 337.5,
        'creator_id'          => $user->getKey(),
        'created_at'          => now(),
        'updated_at'          => now(),
    ]);

    DB::table('accounts_account_move_lines')->insert([
        'move_id'        => $moveId,
        'company_id'     => $company->getKey(),
        'currency_id'    => $currencyId,
        'product_id'     => $product->getKey(),
        'display_type'   => 'product',
        'quantity'       => 15,
        'price_subtotal' => 337.5,
        'price_total'    => 337.5,
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $row = SalesByProduct::rowsQuery()->get()->firstWhere('document', 'INV/TRACE/1');

    expect($row->sku)->toBe('TRKG22')
        ->and($row->country)->toBe($countryName)
        ->and($row->month)->toBe($lastMonth->format('Y-m'));

    $internal = Location::factory()->internal()->create(['company_id' => $company->getKey()]);
    $customer = Location::factory()->customer()->create(['company_id' => $company->getKey()]);
    ProductQuantity::factory()->create(['company_id' => $company->getKey(), 'product_id' => $product->getKey(), 'location_id' => $internal->getKey(), 'quantity' => 7]);
    // Already with a customer: not in stock.
    ProductQuantity::factory()->create(['company_id' => $company->getKey(), 'product_id' => $product->getKey(), 'location_id' => $customer->getKey(), 'quantity' => 40]);

    FilamentHelper::bootAdminPanel();
    $page = Livewire::test(SalesByProduct::class)->call('showReport')
        ->assertOk()
        ->assertSee('TRKG22')
        ->assertSee(__('sales::filament/clusters/reporting.by-product.stock.heading'))
        ->instance();

    $summary = collect($page->stockSummary())->firstWhere('product', 'KG22 GPS Tracker');

    expect($summary['sold'])->toBe(15.0)
        ->and($summary['on_hand'])->toBe(7.0)
        ->and($summary['suggested'])->toBe(5.0)
        ->and($summary['forecast'])->toBeNull()
        ->and($page->extraPdfTables()[0]['rows'])->not->toBeEmpty();

    $nextMonth = now()->startOfMonth()->addMonth()->toDateString();

    // The dialog starts at the suggestion; the person keeps it or types over it.
    expect(SalesByProduct::forecastStartingQuantity($product->getKey(), $nextMonth))->toBe(5.0);

    Livewire::test(SalesByProduct::class)->call('showReport')
        ->callAction('setForecast', ['product_id' => $product->getKey(), 'month' => $nextMonth, 'quantity' => 50])
        ->assertHasNoActionErrors();

    expect(collect(Livewire::test(SalesByProduct::class)->call('showReport')->instance()->stockSummary())->firstWhere('product', 'KG22 GPS Tracker')['forecast'])->toBe(50.0)
        ->and(SalesByProduct::forecastStartingQuantity($product->getKey(), $nextMonth))->toBe(50.0);

    // Saving again replaces the figure for that month rather than adding a row.
    SalesByProduct::saveForecast($product->getKey(), $nextMonth, 40);
    expect(ProductForecast::query()->where('product_id', $product->getKey())->count())->toBe(1)
        ->and(ProductForecast::query()->where('product_id', $product->getKey())->value('quantity'))->toBe(40.0);
});

/**
 * Set forecast re-reads the product through its company scope: another
 * client's product is refused even when its id is sent directly.
 */
it('refuses a forecast for another company\'s product', function (): void {
    $other = Company::factory()->create();
    $foreign = SaleHelper::product(['company_id' => $other->getKey()]);

    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    expect(fn () => SalesByProduct::saveForecast($foreign->getKey(), now()->startOfMonth()->addMonth()->toDateString(), 10))
        ->toThrow(ModelNotFoundException::class);

    expect(ProductForecast::query()->withoutGlobalScopes()->where('product_id', $foreign->getKey())->exists())->toBeFalse();
});

/**
 * User, 2026-12-15 ("for simplicity's sake ... turned on once for all
 * products so all can be projected"): Forecast all products gives every
 * product sold in the last three full months its suggested figure in one
 * click, keeps a figure already set for that month and projects nothing for
 * a product without recent sales. It saves through saveForecast(), whose
 * company re-read the test above pins.
 */
it('forecasts every recently sold product at once and keeps figures already set', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    $partner = SaleHelper::partner();
    $currencyId = SaleHelper::currency()->getKey();
    $lastMonth = now()->startOfMonth()->subMonth()->addDays(4);

    $sell = function ($product, float $quantity) use ($company, $partner, $currencyId, $user, $lastMonth): void {
        $moveId = DB::table('accounts_account_moves')->insertGetId([
            'company_id'          => $company->getKey(),
            'partner_id'          => $partner->getKey(),
            'name'                => 'INV/ALL/'.$product->getKey(),
            'move_type'           => 'out_invoice',
            'state'               => 'posted',
            'date'                => $lastMonth->toDateString(),
            'invoice_date'        => $lastMonth->toDateString(),
            'amount_total'        => $quantity * 10,
            'amount_total_signed' => $quantity * 10,
            'creator_id'          => $user->getKey(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        DB::table('accounts_account_move_lines')->insert([
            'move_id'        => $moveId,
            'company_id'     => $company->getKey(),
            'currency_id'    => $currencyId,
            'product_id'     => $product->getKey(),
            'display_type'   => 'product',
            'quantity'       => $quantity,
            'price_subtotal' => $quantity * 10,
            'price_total'    => $quantity * 10,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    };

    $tracker = SaleHelper::product(['company_id' => $company->getKey(), 'name' => 'Tracker']);
    $sensor = SaleHelper::product(['company_id' => $company->getKey(), 'name' => 'Sensor']);
    $unsold = SaleHelper::product(['company_id' => $company->getKey(), 'name' => 'Unsold']);
    $sell($tracker, 15);
    $sell($sensor, 7);

    $nextMonth = now()->startOfMonth()->addMonth()->toDateString();
    SalesByProduct::saveForecast($sensor->getKey(), $nextMonth, 99);

    FilamentHelper::bootAdminPanel();
    Livewire::test(SalesByProduct::class)
        ->callAction('forecastAll', ['month' => $nextMonth])
        ->assertHasNoActionErrors();

    $figures = ProductForecast::query()->whereDate('month', $nextMonth)->pluck('quantity', 'product_id');

    expect($figures[$tracker->getKey()])->toBe(5.0)
        ->and($figures[$sensor->getKey()])->toBe(99.0)
        ->and($figures->has($unsold->getKey()))->toBeFalse()
        ->and(SalesByProduct::forecastAllProducts($nextMonth))->toBe(['set' => 0, 'kept' => 2]);
});

/**
 * Gross margin (I1 reports, 2026-12-02): a row's cost is what its deliveries
 * were booked at (valuation layers, perpetual companies), else the product's
 * cost price; margin is sales less cost, and a row without a cost has none.
 */
it('costs a delivered order line at its booked cost and an invoice line at the cost price', function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_sale_sales_by_product']);

    $product = SaleHelper::product(['company_id' => $company->getKey(), 'cost' => 12]);
    $partner = SaleHelper::partner();

    $moveId = DB::table('accounts_account_moves')->insertGetId([
        'company_id'          => $company->getKey(),
        'partner_id'          => $partner->getKey(),
        'name'                => 'INV/MARGIN/1',
        'move_type'           => 'out_invoice',
        'state'               => 'posted',
        'date'                => now()->toDateString(),
        'invoice_date'        => now()->toDateString(),
        'amount_total'        => 80,
        'amount_total_signed' => 80,
        'creator_id'          => $user->getKey(),
        'created_at'          => now(),
        'updated_at'          => now(),
    ]);
    DB::table('accounts_account_move_lines')->insert([
        'move_id'        => $moveId,
        'company_id'     => $company->getKey(),
        'currency_id'    => SaleHelper::currency()->getKey(),
        'product_id'     => $product->getKey(),
        'display_type'   => 'product',
        'quantity'       => 4,
        'price_subtotal' => 80,
        'price_total'    => 80,
        'created_at'     => now(),
        'updated_at'     => now(),
    ]);

    $order = SaleHelper::order(['company_id' => $company->getKey(), 'user_id' => $user->getKey()]);
    $line = SaleHelper::line($order, $product, 3, 20);
    SaleHelper::compute($order);
    DB::table('sales_orders')->where('id', $order->getKey())->update(['state' => 'sale', 'name' => 'SO/MARGIN/1']);

    // Delivered at a booked cost of 10 each, not the product's 12.
    $delivery = InventoryMove::withoutEvents(fn () => InventoryMove::factory()->create([
        'company_id' => $company->getKey(), 'product_id' => $product->getKey(), 'sale_order_line_id' => $line->getKey(),
    ]));
    $layer = new ValuationLayer([
        'product_id' => $product->getKey(), 'move_id' => $delivery->getKey(), 'kind' => ValuationLayer::DELIVERY,
        'quantity'   => -3, 'unit_cost' => 10, 'value' => -30,
    ]);
    $layer->company_id = $company->getKey();
    $layer->save();

    $rows = SalesByProduct::rowsQuery()->get()->keyBy('document');

    expect((float) $rows['INV/MARGIN/1']->cost)->toBe(48.0)
        ->and(SalesByProduct::marginOf($rows['INV/MARGIN/1']->untaxed, $rows['INV/MARGIN/1']->cost))->toBe(32.0)
        ->and(SalesByProduct::marginPercentOf($rows['INV/MARGIN/1']->untaxed, $rows['INV/MARGIN/1']->cost))->toBe(40.0)
        ->and((float) $rows['SO/MARGIN/1']->cost)->toBe(30.0)
        ->and(SalesByProduct::marginOf($rows['SO/MARGIN/1']->untaxed, $rows['SO/MARGIN/1']->cost))->toBe(30.0)
        ->and(SalesByProduct::marginOf(50, null))->toBeNull();

    FilamentHelper::bootAdminPanel();
    Livewire::test(SalesByProduct::class)->call('showReport')->assertOk()->assertSee(__('sales::filament/clusters/reporting.by-product.columns.gross-margin'));
});
