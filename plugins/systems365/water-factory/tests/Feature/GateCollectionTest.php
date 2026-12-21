<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\QuickPayment;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Gate money (plan 13 GF-7, §6.5, A-GF-4, D-GF-16): security's record is not
 * a payment until the office counts it; a short count is a money difference,
 * never an invoice change; a guard without a phone is recorded for by
 * someone with the right, and nobody else may name another holder.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

const GATE_MONEY = [
    GateCollections::PERMISSION_RECORD, GateCollections::PERMISSION_HANDOVER, GateSales::PERMISSION_LOAD,
    GateSales::PERMISSION_SELL, 'create_invoice_payment', 'view_any_water_factory_gate::collection',
];

/** @return array<string, mixed> */
function moneyFactory(): array
{
    $ready = gateFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['security_collections' => true]);
    FilamentHelper::actingAsCompanyUser($ready['company'], GATE_MONEY);

    return $ready;
}

function waitingLoad(array $ready, int $bags = 100, string $key = 'm-load'): GateLoad
{
    return app(GateLoading::class)->loadWithoutInvoice($ready['company'], [
        'product_id' => $ready['sachet']->id, 'quantity' => $bags, 'driver_name' => 'Kofi',
    ], $key);
}

function takeMoney(array $ready, array $data, string $key): GateCollection
{
    return app(GateCollections::class)->record($ready['company'], $data, $key);
}

it('records money for a waiting load without booking a payment', function (): void {
    $ready = moneyFactory();
    $load = waitingLoad($ready);
    $payments = Payment::withoutGlobalScopes()->count();

    $collection = takeMoney($ready, ['gate_load_id' => $load->id, 'amount' => 250, 'method' => 'cash'], 'c-1');

    expect($collection->state)->toBe('held')
        ->and($collection->collected_by_id)->toBe(auth()->id())
        ->and($collection->source)->toBe('own')
        ->and($load->refresh()->payment_state)->toBe('with_security')
        ->and(Payment::withoutGlobalScopes()->count())->toBe($payments);
});

it('records once when the same key is sent twice', function (): void {
    $ready = moneyFactory();

    $first = takeMoney($ready, ['amount' => 50, 'method' => 'cash'], 'c-2');
    $second = takeMoney($ready, ['amount' => 999, 'method' => 'cash'], 'c-2');

    expect($second->id)->toBe($first->id)->and(GateCollection::withoutGlobalScopes()->count())->toBe(1);
});

it('lets someone with the right record for a guard who phoned it in, and nobody else', function (): void {
    $ready = moneyFactory();

    expect(fn () => takeMoney($ready, ['amount' => 50, 'method' => 'cash', 'collected_by_name' => 'Yaw the guard'], 'c-3'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    FilamentHelper::actingAsCompanyUser($ready['company'], [...GATE_MONEY, GateCollections::PERMISSION_FOR_OTHERS]);
    $supervisor = auth()->id();

    $collection = takeMoney($ready, ['amount' => 50, 'method' => 'cash', 'collected_by_name' => 'Yaw the guard'], 'c-4');

    expect($collection->collected_by_id)->toBeNull()
        ->and($collection->collected_by_name)->toBe('Yaw the guard')
        ->and($collection->recorded_by_id)->toBe($supervisor)
        ->and($collection->source)->toBe('phone');
});

it('refuses a holder who is not one of the company\'s security people', function (): void {
    $ready = moneyFactory();
    FilamentHelper::actingAsCompanyUser($ready['company'], [...GATE_MONEY, GateCollections::PERMISSION_FOR_OTHERS]);
    $stranger = DB::table('users')->insertGetId(['name' => 'Stranger', 'email' => 'stranger@example.test', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);

    expect(fn () => takeMoney($ready, ['amount' => 50, 'method' => 'cash', 'collected_by_id' => $stranger], 'c-5'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));
});

it('hands over cash as one payment that pays the load\'s invoice', function (): void {
    $ready = moneyFactory();
    $load = waitingLoad($ready, 100, 'm-6');
    $collection = takeMoney($ready, ['gate_load_id' => $load->id, 'amount' => 250, 'method' => 'cash'], 'c-6');

    // Money with security: the office may make the invoice without taking payment again.
    $load = app(GateSales::class)->invoiceLoad($load, null, false);

    expect($load->payment_state)->toBe('with_security');

    $handover = app(GateCollections::class)->handover($ready['company'], [$collection->id], 250, $ready['cash'], 'h-6');
    $again = app(GateCollections::class)->handover($ready['company'], [$collection->id], 250, $ready['cash'], 'h-6');

    expect($again->id)->toBe($handover->id)
        ->and($handover->difference_id)->toBeNull()
        ->and($collection->refresh()->state)->toBe('handed_over')
        ->and($collection->payment_id)->not->toBeNull()
        ->and(QuickPayment::openAmount(Move::withoutGlobalScopes()->findOrFail($load->invoice_id)))->toBe(0.0)
        ->and($load->refresh()->payment_state)->toBe('paid');
});

it('lists a short count as a money difference and leaves the invoice alone', function (): void {
    $ready = moneyFactory();
    $collection = takeMoney($ready, ['amount' => 300, 'method' => 'cash'], 'c-7');

    $handover = app(GateCollections::class)->handover($ready['company'], [$collection->id], 280, $ready['cash'], 'h-7');

    $difference = Difference::query()->findOrFail($handover->difference_id);

    expect($difference->kind)->toBe(DifferenceKind::MONEY_SHORT)
        ->and((float) $difference->amount)->toBe(20.0)
        ->and((float) Payment::withoutGlobalScopes()->findOrFail($collection->refresh()->payment_id)->amount)->toBe(300.0);
});

it('refuses a count above what was recorded, and money already handed over', function (): void {
    $ready = moneyFactory();
    $collection = takeMoney($ready, ['amount' => 100, 'method' => 'cash'], 'c-8');

    expect(fn () => app(GateCollections::class)->handover($ready['company'], [$collection->id], 120, $ready['cash'], 'h-8'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.counted-above-recorded'));

    app(GateCollections::class)->handover($ready['company'], [$collection->id], 100, $ready['cash'], 'h-9');

    expect(fn () => app(GateCollections::class)->handover($ready['company'], [$collection->id], 100, $ready['cash'], 'h-10'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.collection-not-held'));
});

it('lets a guard record but not hand over', function (): void {
    $ready = moneyFactory();
    FilamentHelper::actingAsCompanyUser($ready['company'], [GateCollections::PERMISSION_RECORD]);
    $collection = takeMoney($ready, ['amount' => 10, 'method' => 'cash'], 'c-11');

    expect(fn () => app(GateCollections::class)->handover($ready['company'], [$collection->id], 10, $ready['cash'], 'h-11'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('pays a later invoice from money already handed over', function (): void {
    $ready = moneyFactory();
    $load = waitingLoad($ready, 100, 'm-12');
    $collection = takeMoney($ready, ['gate_load_id' => $load->id, 'amount' => 250, 'method' => 'cash'], 'c-12');
    app(GateCollections::class)->handover($ready['company'], [$collection->id], 250, $ready['cash'], 'h-12');

    $invoiced = app(GateSales::class)->invoiceLoad($load, null, false);

    expect($invoiced->payment_state)->toBe('paid')
        ->and(QuickPayment::openAmount(Move::withoutGlobalScopes()->findOrFail($invoiced->invoice_id)))->toBe(0.0);
});

it('still asks where the money went for a load nobody has paid', function (): void {
    $ready = moneyFactory();
    $load = waitingLoad($ready, 10, 'm-13');

    expect(fn () => app(GateSales::class)->invoiceLoad($load, null, false))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.gate-needs-journal'));
});
