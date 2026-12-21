<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\Move;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Operation;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Models\Order;
use Systems365\WaterFactory\Models\CreditCustomer;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Load without invoice (plan 13 GF-6, Route B, scenarios 6 and 7): the
 * loader records what left, stock leaves once, the office is told, and
 * "Make invoice" bills the same order later without moving stock again.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

function loadWithout(array $ready, int $quantity, array $data = [], string $key = 'b-1'): GateLoad
{
    return app(GateLoading::class)->loadWithoutInvoice($ready['company'], array_merge([
        'product_id'           => $ready['sachet']->id,
        'quantity'             => $quantity,
        'driver_name'          => 'Kofi',
        'vehicle_registration' => 'gr 55-21',
    ], $data), $key);
}

function doneDeliveries(GateLoad $load): int
{
    return Operation::withoutGlobalScopes()
        ->where('id', $load->operation_id)
        ->where('state', OperationState::DONE)
        ->count();
}

it('loads 100 without an invoice: stock leaves once and the load waits', function (): void {
    $ready = gateFactory();

    $load = loadWithout($ready, 100);

    expect($load->invoice_state)->toBe('waiting')
        ->and($load->payment_state)->toBe('unpaid')
        ->and($load->invoice_id)->toBeNull()
        ->and($load->gate_sale_id)->toBeNull()
        ->and($load->vehicle_registration)->toBe('GR 55-21')
        ->and(doneDeliveries($load))->toBe(1);
});

it('loads once and makes the new driver once when the same key is sent twice', function (): void {
    $ready = gateFactory();

    $first = loadWithout($ready, 100, ['driver_name' => null, 'driver' => ['name' => 'Ama', 'phone' => '0200']], 'b-2');
    $second = loadWithout($ready, 100, ['driver_name' => null, 'driver' => ['name' => 'Ama', 'phone' => '0200']], 'b-2');

    expect($second->id)->toBe($first->id)
        ->and(GateLoad::withoutGlobalScopes()->count())->toBe(1)
        ->and(GateDriver::withoutGlobalScopes()->count())->toBe(1);
});

it('tells the office that a load is waiting', function (): void {
    $ready = gateFactory();

    loadWithout($ready, 40, [], 'b-3');

    expect(DB::table('notifications')->where('notifiable_id', auth()->id())->count())->toBeGreaterThanOrEqual(1);
});

it('makes the invoice later from the same order, paid, without moving stock again', function (): void {
    $ready = gateFactory();
    $load = loadWithout($ready, 100, [], 'b-4');

    $invoiced = app(GateSales::class)->invoiceLoad($load, $ready['cash'], false);
    $again = app(GateSales::class)->invoiceLoad($load, $ready['cash'], false);

    expect($invoiced->invoice_state)->toBe('linked')
        ->and($invoiced->payment_state)->toBe('paid')
        ->and($invoiced->invoice_id)->not->toBeNull()
        ->and($again->invoice_id)->toBe($invoiced->invoice_id)
        ->and(Move::withoutGlobalScopes()->whereKey($invoiced->invoice_id)->value('amount_untaxed'))->toEqual(250.0)
        ->and(doneDeliveries($load))->toBe(1)
        ->and(Order::withoutGlobalScopes()->findOrFail($load->sale_order_id)->operations()->withoutGlobalScopes()->count())->toBe(1);
});

it('leaves an invoice on credit only for a customer on the credit list', function (): void {
    $ready = gateFactory();
    $customer = Partner::query()->create(['name' => 'Mama Ama', 'company_id' => $ready['company']->id]);
    $load = loadWithout($ready, 10, ['customer_id' => $customer->id], 'b-5');

    expect(fn () => app(GateSales::class)->invoiceLoad($load, null, true))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-on-credit-list'));

    CreditCustomer::query()->create(['company_id' => $ready['company']->id, 'partner_id' => $customer->id]);

    expect(app(GateSales::class)->invoiceLoad($load, null, true)->payment_state)->toBe('on_credit');
});

it('lets only the cashier make the invoice and only the loader load', function (): void {
    $ready = gateFactory();
    $load = loadWithout($ready, 10, [], 'b-6');

    FilamentHelper::actingAsCompanyUser($ready['company'], [GateSales::PERMISSION_LOAD]);

    expect(fn () => app(GateSales::class)->invoiceLoad($load, $ready['cash'], false))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    FilamentHelper::actingAsCompanyUser($ready['company'], [GateSales::PERMISSION_SELL, 'create_invoice_payment']);

    expect(fn () => loadWithout($ready, 10, [], 'b-7'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('counts loads waiting for an invoice on the overview', function (): void {
    $ready = gateFactory();
    loadWithout($ready, 10, [], 'b-8');
    loadWithout($ready, 10, [], 'b-9');

    expect(GateLoad::query()->where('invoice_state', 'waiting')->count())->toBe(2);
});
