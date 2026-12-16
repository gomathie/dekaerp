<?php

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
    FilamentHelper::actingAsCompanyUser($mine, ['close_water_factory_closeout']);

    $driver = Driver::factory()->create(['company_id' => $theirs->id, 'is_active' => true]);
    $trip = Trip::query()->create([
        'company_id' => $theirs->id,
        'state'      => TripState::PLANNED,
        'driver_id'  => $driver->id,
    ]);

    expect(fn () => app(CloseoutService::class)->close($trip, [], 0, 'close-foreign'))
        ->toThrow(\Illuminate\Validation\ValidationException::class);
});
