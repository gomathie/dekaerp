<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Services\WalkInCustomer;
use Systems365\Partner\Models\Partner;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateDrivers;
use Systems365\WaterFactory\Services\GateLoading;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Gate drivers as known people (plan 13 GF-5b, D-GF-15, owner answers
 * 2026-12-21): a typed name reuses the one driver of that name, a picked
 * driver brings his usual customer, registrations are stored in one form,
 * and another company's driver, customer or Fleet driver is refused.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});
it('keeps one driver for the same typed name and stores the plate in one form', function (): void {
    $ready = gateFactory();

    $first = gateSale($ready, 10, ['driver_name' => 'Kofi  Mensah', 'vehicle_registration' => 'gr 1234-24'], 'd-1');
    $second = gateSale($ready, 10, ['driver_name' => 'kofi mensah', 'vehicle_registration' => 'GR  1234-24'], 'd-2');

    expect($first->gate_driver_id)->not->toBeNull()
        ->and($second->gate_driver_id)->toBe($first->gate_driver_id)
        ->and($second->vehicle_registration)->toBe('GR 1234-24')
        ->and(GateDriver::withoutGlobalScopes()->count())->toBe(1)
        ->and(GateDriver::withoutGlobalScopes()->first()->last_vehicle_registration)->toBe('GR 1234-24');
});

it('creates a new driver with his phone from the sale body', function (): void {
    $ready = gateFactory();

    $sale = gateSale($ready, 10, ['driver_name' => null, 'driver' => ['name' => 'Yaw', 'phone' => '0244000000']], 'd-3');

    expect($sale->gateDriver->name)->toBe('Yaw')
        ->and($sale->gateDriver->phone)->toBe('0244000000');
});

it('fills in the picked driver\'s usual customer when none is chosen', function (): void {
    $ready = gateFactory();
    $customer = Partner::query()->create(['name' => 'Ama Stores', 'company_id' => $ready['company']->id]);
    $driver = GateDriver::query()->create(['company_id' => $ready['company']->id, 'name' => 'Kwame', 'customer_id' => $customer->id]);

    $sale = gateSale($ready, 10, ['driver_name' => null, 'gate_driver_id' => $driver->id], 'd-4');

    expect($sale->customer_id)->toBe($customer->id)
        ->and($sale->gate_driver_id)->toBe($driver->id);
});

it('carries the sale\'s driver onto the load', function (): void {
    $ready = gateFactory();
    $sale = gateSale($ready, 20, [], 'd-5');

    $load = app(GateLoading::class)->load($sale, 20, 'load-d5');

    expect($load->gate_driver_id)->toBe($sale->gate_driver_id)
        ->and(GateLoad::withoutGlobalScopes()->whereNotNull('gate_driver_id')->count())->toBe(1);
});

it('refuses another company\'s driver', function (): void {
    $ready = gateFactory();
    $other = WaterFactoryHelper::company();
    $foreign = DB::table('water_factory_gate_drivers')->insertGetId([
        'company_id' => $other->id, 'name' => 'Foreign', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => gateSale($ready, 10, ['driver_name' => null, 'gate_driver_id' => $foreign], 'd-6'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));
});

it('refuses a driver linked to another company\'s customer', function (): void {
    $ready = gateFactory();
    $other = WaterFactoryHelper::company();
    $foreign = DB::table('partners_partners')->insertGetId([
        'name' => 'Foreign', 'company_id' => $other->id, 'account_type' => 'company', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => GateDriver::query()->create(['company_id' => $ready['company']->id, 'name' => 'X', 'customer_id' => $foreign]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));
});

it('suggests drivers by name, phone or plate after three letters', function (): void {
    $ready = gateFactory();
    gateSale($ready, 10, ['driver_name' => 'Kofi Mensah', 'vehicle_registration' => 'GR 1234-24'], 'd-7');

    $search = app(GateDrivers::class);

    expect($search->search($ready['company']->id, 'ko'))->toHaveCount(0)
        ->and($search->search($ready['company']->id, 'kof'))->toHaveCount(1)
        ->and($search->search($ready['company']->id, 'gr12'))->toHaveCount(1)
        ->and($search->search(WaterFactoryHelper::company()->id, 'kofi'))->toHaveCount(0);
});

it('makes a typed driver his own customer when no customer is chosen, once', function (): void {
    // Owner, 2026-12-26: the buyer is normally the driver (option 3), so a
    // repeat buyer gets his own invoices instead of the walk-in contact.
    $ready = gateFactory();

    $first = gateSale($ready, 10, ['driver_name' => null, 'driver' => ['name' => 'Esi Boateng', 'phone' => '0244111222']], 'own-1');
    $second = gateSale($ready, 10, ['driver_name' => 'esi boateng'], 'own-2');

    $contact = Partner::withoutGlobalScopes()->find($first->customer_id);

    expect($contact->name)->toBe('Esi Boateng')
        ->and($contact->phone)->toBe('0244111222')
        ->and((int) $contact->company_id)->toBe($ready['company']->id)
        ->and($contact->reference)->not->toBe(WalkInCustomer::REFERENCE)
        ->and($second->customer_id)->toBe($first->customer_id)
        ->and((int) $first->gateDriver->customer_id)->toBe($contact->id)
        ->and(Partner::withoutGlobalScopes()->where('name', 'Esi Boateng')->count())->toBe(1);
});

it('gives a driver once linked to the walk-in contact a contact of his own', function (): void {
    $ready = gateFactory();
    $walkIn = app(WalkInCustomer::class)->forCompany($ready['company']->id);
    $driver = GateDriver::query()->create(['company_id' => $ready['company']->id, 'name' => 'Kojo', 'customer_id' => $walkIn->id]);

    $sale = gateSale($ready, 10, ['driver_name' => null, 'gate_driver_id' => $driver->id], 'own-3');

    expect($sale->customer_id)->not->toBe($walkIn->id)
        ->and(Partner::withoutGlobalScopes()->find($sale->customer_id)->name)->toBe('Kojo');
});

it('names the chosen customer as the driver when no driver is given', function (): void {
    $ready = gateFactory();
    $customer = Partner::query()->create(['name' => 'Abena Owusu', 'phone' => '0200333444', 'company_id' => $ready['company']->id]);

    $sale = gateSale($ready, 10, ['driver_name' => null, 'customer_id' => $customer->id], 'own-4');

    expect($sale->customer_id)->toBe($customer->id)
        ->and($sale->gateDriver->name)->toBe('Abena Owusu')
        ->and($sale->gateDriver->phone)->toBe('0200333444')
        ->and((int) $sale->gateDriver->customer_id)->toBe($customer->id);
});

it('keeps the walk-in customer when nobody is named', function (): void {
    $ready = gateFactory();

    $sale = gateSale($ready, 10, ['driver_name' => null], 'own-5');

    expect($sale->customer_id)->toBe(app(WalkInCustomer::class)->forCompany($ready['company']->id)->id)
        ->and($sale->gate_driver_id)->toBeNull();
});
