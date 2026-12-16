<?php

use Carbon\CarbonImmutable;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\FuelConsumption;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * WP-15: fuel use in litres per 100 km, the one rule in FuelConsumption,
 * shown on the Fuel log and in Logistics' Vehicle costs report.
 */
beforeEach(function () {
    FleetHelper::install();

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));
});

function fillUp(Vehicle $vehicle, string $at, float $litres, ?float $odometer): FuelEntry
{
    return FuelEntry::factory()->create([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => $at,
        'litres'     => $litres,
        'odometer'   => $odometer,
    ]);
}

it('works out litres per 100 km between two readings, leaving out the first fill-up and counting one without a reading', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_fuel::entry']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $other = Vehicle::factory()->create(['company_id' => $company->id]);

    $first = fillUp($vehicle, '2026-06-01 08:00', 80, 10000);
    $between = fillUp($vehicle, '2026-06-03 08:00', 20, null);
    fillUp($other, '2026-06-04 08:00', 300, 50000);
    $last = fillUp($vehicle, '2026-06-05 08:00', 40, 10500);

    $consumption = app(FuelConsumption::class);

    // (20 + 40) litres over 500 km; the first 80 litres replaced fuel burnt earlier.
    expect($consumption->forPeriod(CarbonImmutable::parse('2026-06-01'), CarbonImmutable::parse('2026-06-15'))[$vehicle->id])->toBe(12.0)
        ->and($consumption->sinceLastFill($last))->toBe(12.0)
        ->and($consumption->sinceLastFill($first))->toBeNull()
        ->and($consumption->sinceLastFill($between))->toBeNull();
});

it('gives no fuel use with a single reading or no distance between readings', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_fuel::entry']);

    $single = Vehicle::factory()->create(['company_id' => $company->id]);
    $parked = Vehicle::factory()->create(['company_id' => $company->id]);

    fillUp($single, '2026-06-01 08:00', 50, 2000);
    fillUp($single, '2026-06-02 08:00', 30, null);
    fillUp($parked, '2026-06-01 08:00', 50, 3000);
    $again = fillUp($parked, '2026-06-02 08:00', 10, 3000);

    $figures = app(FuelConsumption::class)->forPeriod(CarbonImmutable::parse('2026-06-01'), CarbonImmutable::parse('2026-06-15'));

    expect($figures[$single->id])->toBeNull()
        ->and($figures[$parked->id])->toBeNull()
        ->and(app(FuelConsumption::class)->sinceLastFill($again))->toBeNull();
});
