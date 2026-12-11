<?php

use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleDowntime;
use Systems365\Logistics\Enums\OffRoadCheck;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\TripNotDispatchable;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

/**
 * An assigned trip with a vehicle that has been off the road since yesterday
 * (WP-25, K3).
 */
function offRoadAssignedTrip($company, bool $offTheRoad = true): Trip
{
    $vehicle = Vehicle::factory()->create([
        'company_id'      => $company->id,
        'registration_no' => 'GR-1234-25',
        'is_active'       => true,
    ]);

    if ($offTheRoad) {
        VehicleDowntime::factory()->open()->create([
            'vehicle_id' => $vehicle->id,
            'starts_at'  => now()->subDay(),
        ]);
    }

    $driver = Driver::factory()->create([
        'company_id'         => $company->id,
        'is_active'          => true,
        'license_expires_at' => now()->addYear(),
    ]);

    return Trip::create([
        'company_id'       => $company->id,
        'state'            => TripState::ASSIGNED,
        'vehicle_id'       => $vehicle->id,
        'driver_id'        => $driver->id,
        'planned_start_at' => null,
    ]);
}

it('warns about a vehicle off the road by default and still dispatches it', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = offRoadAssignedTrip($company);

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    expect(CompanySetting::forCompany($company->id)->off_road_check)->toBe(OffRoadCheck::WARN)
        ->and($service->warnings($trip))->toBe(['Vehicle GR-1234-25 is recorded off the road (Repair).']);

    $service->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('refuses to dispatch a vehicle off the road when the company blocks it', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = offRoadAssignedTrip($company);

    CompanySetting::forCompany($company->id)->forceFill(['off_road_check' => OffRoadCheck::BLOCK])->save();

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    // Blocking replaces the warning: warning as well would say "you may".
    expect($service->offTheRoadWarnings($trip))->toBe([]);

    expect(fn () => $service->dispatch($trip))
        ->toThrow(TripNotDispatchable::class, 'Vehicle GR-1234-25 is off the road and cannot be dispatched. Put it back in service first.');

    expect($trip->refresh()->state)->toBe(TripState::ASSIGNED);
});

it('says nothing about a vehicle that is back in service', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = offRoadAssignedTrip($company, offTheRoad: false);

    VehicleDowntime::factory()->create([
        'vehicle_id' => $trip->vehicle_id,
        'starts_at'  => now()->subDays(3),
        'ends_at'    => now()->subDay(),
    ]);

    CompanySetting::forCompany($company->id)->forceFill(['off_road_check' => OffRoadCheck::BLOCK])->save();

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    app(DispatchService::class)->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});
