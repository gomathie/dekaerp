<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Services\WalkInCustomer;
use Systems365\Inventory\Models\Product;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Enums\ProductType;
use Systems365\Sale\Models\Order;
use Systems365\WaterFactory\Models\CreditCustomer;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Gate sale and loading (plan 13 GF-5, scenario 5, D-GF-13, D-GF-14).
 *
 * The cashier sells and invoices; the loader loads against the sale, from
 * the newest batch when stock runs short. Only customers on the credit list
 * load before paying, a vehicle is just text, and nothing is loaded twice.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

it('generates the gate permissions the services ask for', function (): void {
    FilamentHelper::bootAdminPanel();

    $keys = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($keys)->toContain(GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'view_any_water_factory_credit::customer');
});

it('sells a paid walk-in sale with one confirmed order and invoice', function (): void {
    $ready = gateFactory();

    // Walk-in only when nobody is named: a named driver becomes his own
    // customer since 2026-12-26 (GateDriverTest).
    $sale = gateSale($ready, 200, ['driver_name' => null]);

    expect($sale->customer_id)->toBe(app(WalkInCustomer::class)->forCompany($ready['company']->id)->id)
        ->and($sale->on_credit)->toBeFalse()
        ->and($sale->vehicle_registration)->toBe('GR 1234-24')
        ->and($sale->invoice_id)->not->toBeNull()
        ->and(Order::withoutGlobalScopes()->where('id', $sale->sale_order_id)->count())->toBe(1)
        ->and($sale->remaining())->toBe(200);
});

it('returns the stored sale when the same key is sent twice', function (): void {
    $ready = gateFactory();

    $first = gateSale($ready, 100);
    $second = gateSale($ready, 999);

    expect($second->id)->toBe($first->id)
        ->and(GateSale::withoutGlobalScopes()->count())->toBe(1);
});

it('refuses credit for a customer who is not on the credit list, and allows a listed one', function (): void {
    $ready = gateFactory();
    $customer = Partner::query()->create(['name' => 'Mama Ama Shop', 'company_id' => $ready['company']->id]);

    expect(fn () => gateSale($ready, 50, ['customer_id' => $customer->id, 'on_credit' => true, 'journal_id' => null]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-on-credit-list'));

    FilamentHelper::actingAsCompanyUser($ready['company'], [GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'create_invoice_payment', 'create_water_factory_credit::customer']);
    CreditCustomer::query()->create(['company_id' => $ready['company']->id, 'partner_id' => $customer->id]);

    $sale = gateSale($ready, 50, ['customer_id' => $customer->id, 'on_credit' => true, 'journal_id' => null], 'credit-1');

    expect($sale->on_credit)->toBeTrue();
});

it('asks where the money went when the sale is not on credit', function (): void {
    $ready = gateFactory();

    expect(fn () => gateSale($ready, 10, ['journal_id' => null]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.gate-needs-journal'));
});

it('loads part of a sale and leaves the rest to load', function (): void {
    $ready = gateFactory();
    $sale = gateSale($ready, 200);

    $load = app(GateLoading::class)->load($sale, 120, 'load-1', 'GT 55-21');

    expect((float) $load->quantity)->toBe(120.0)
        ->and($load->went_below_stock)->toBeFalse()
        ->and($load->vehicle_registration)->toBe('GT 55-21')
        ->and($sale->refresh()->remaining())->toBe(80);

    $again = app(GateLoading::class)->load($sale, 120, 'load-1');

    expect($again->id)->toBe($load->id)
        ->and($sale->refresh()->remaining())->toBe(80);
});

it('refuses to load more than is left on the sale', function (): void {
    $ready = gateFactory();
    $sale = gateSale($ready, 100);

    app(GateLoading::class)->load($sale, 80, 'load-1');

    expect(fn () => app(GateLoading::class)->load($sale, 30, 'load-2'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.more-than-sold', ['remaining' => 20]));
});

it('loads from the newest batch below zero with a warning when stock runs short', function (): void {
    $ready = gateFactory(onHand: 50);
    $sale = gateSale($ready, 80);

    $load = app(GateLoading::class)->load($sale, 80, 'load-1');

    expect($load->went_below_stock)->toBeTrue()
        ->and($sale->refresh()->remaining())->toBe(0);
});

it('refuses a load time far in the future or days ago', function (): void {
    $ready = gateFactory();
    $sale = gateSale($ready, 10);

    expect(fn () => app(GateLoading::class)->load($sale, 5, 'late', null, now()->subDays(4)))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.loaded-at-out-of-range'));
});

it('refuses a sale while the gate sales part is off', function (): void {
    $ready = gateFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['gate_sales' => false, 'truck_deliveries' => true]);
    FilamentHelper::actingAsCompanyUser($ready['company'], [GateSales::PERMISSION_SELL]);

    expect(fn () => gateSale($ready, 10))->toThrow(ValidationException::class, __('water-factory::exceptions.part-off'));
});

it('refuses a sale without the cashier permission', function (): void {
    $ready = gateFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], [GateSales::PERMISSION_LOAD]);

    expect(fn () => gateSale($ready, 10))->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('refuses another company\'s customer', function (): void {
    $ready = gateFactory();
    $other = WaterFactoryHelper::company();
    $foreign = DB::table('partners_partners')->insertGetId([
        'name' => 'Foreign', 'company_id' => $other->id, 'account_type' => 'company', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => gateSale($ready, 10, ['customer_id' => $foreign]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));
});

it('refuses a sale while the product has no price', function (): void {
    $ready = gateFactory();
    $ready['sachet']->forceFill(['price' => 0])->save();

    expect(fn () => gateSale($ready, 10))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.gate-no-price'));
});

it('gives the starter bag ordered-quantity invoicing and refuses a gate sale whose invoice would be empty', function (): void {
    $ready = gateFactory();

    // Sentry DEKAERP-33: a bag invoiced on delivered quantities made an
    // empty invoice, and paying it failed with a server error.
    expect($ready['sachet']->refresh()->invoice_policy)->toBe('order');

    $ready['sachet']->forceFill(['invoice_policy' => 'delivery'])->save();

    expect(fn () => gateSale($ready, 10))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.gate-invoice-policy'));
});

it('offers and sells only stocked goods at the gate, never a service product', function (): void {
    $ready = gateFactory();
    $freight = Product::query()->create([
        'type'         => ProductType::SERVICE,
        'name'         => 'Freight',
        'uom_id'       => $ready['sachet']->uom_id,
        'uom_po_id'    => $ready['sachet']->uom_id,
        'category_id'  => $ready['sachet']->category_id,
        'company_id'   => $ready['company']->id,
        'enable_sales' => true,
        'price'        => 10,
    ]);

    $offered = GateSales::sellableProducts($ready['company']->id)->pluck('id')->all();

    expect($offered)->toContain($ready['sachet']->id)
        ->not->toContain($freight->id);

    expect(fn () => gateSale($ready, 1, ['product_id' => $freight->id], 'sale-freight'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.gate-not-goods'));
});
