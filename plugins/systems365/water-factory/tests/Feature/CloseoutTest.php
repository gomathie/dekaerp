<?php

use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;
use Systems365\WaterFactory\Enums\CloseoutState;
use Systems365\WaterFactory\Services\CloseoutService;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Delivery-only closeout (plan 13 WF-8). The same key returns the stored
 * closeout. A trip of another company is not closed from this session.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

it('closes a trip once and replays the same key', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    FilamentHelper::actingAsCompanyUser($company, [
        'close_water_factory_closeout',
        'page_water_factory_closeout_page',
    ]);

    $driver = Driver::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'driver_id'  => $driver->id,
        'vehicle_id' => $vehicle->id,
    ]);

    $first = app(CloseoutService::class)->close($trip, [], 0, 'close-1');
    $second = app(CloseoutService::class)->close($trip, [], 0, 'close-1');

    expect($first->state)->toBe(CloseoutState::CLOSED)
        ->and($second->id)->toBe($first->id);
});

it('refuses to close a trip of another company', function (): void {
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $theirs = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    // The other company's records exist before anyone signs in: created as
    // this company's user, the cross-company write guard refuses them first.
    $driver = Driver::factory()->create(['company_id' => $theirs->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $theirs->id,
        'state'      => TripState::PLANNED,
        'driver_id'  => $driver->id,
    ]);

    FilamentHelper::actingAsCompanyUser($mine, ['close_water_factory_closeout']);

    expect(fn () => app(CloseoutService::class)->close($trip, [], 0, 'close-foreign'))
        ->toThrow(ValidationException::class);
});

it('refuses a collection on an invoice that is not for a customer on the trip', function (): void {
    // Review 2026-12-16: any invoice of the company was accepted, with any
    // amount, so a closeout could settle an unrelated customer's debt.
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    FilamentHelper::actingAsCompanyUser($company, [
        'close_water_factory_closeout',
        'page_water_factory_closeout_page',
    ]);

    $driver = Driver::factory()->create(['company_id' => $company->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'driver_id'  => $driver->id,
    ]);
    // Without model events: this company has no chart of accounts, and the
    // refusal is decided before anything is posted.
    $invoice = Move::withoutEvents(fn () => Move::factory()->create([
        'company_id' => $company->id,
        'move_type'  => MoveType::OUT_INVOICE,
    ]));

    expect(fn () => app(CloseoutService::class)->close($trip, [
        ['invoice_id' => $invoice->id, 'amount' => 10, 'method' => 'cash'],
    ], 10, 'close-other-invoice'))->toThrow(
        ValidationException::class,
        __('water-factory::exceptions.invoice-not-on-trip'),
    );
});
