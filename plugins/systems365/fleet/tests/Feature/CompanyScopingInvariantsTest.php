<?php

use Systems365\Fleet\Models\VehicleType;

require_once __DIR__.'/../Helpers/FleetHelper.php';

$plugin = 'fleet';

$shared = [
    VehicleType::class,
];

beforeEach(function () {
    FleetHelper::install();
});

it('finds the models of this plugin that opt into company scoping', function () use ($plugin) {
    // Vehicle, Driver and VehicleType (moved from Logistics in F0),
    // Fleet's own CompanySetting, VehicleDowntime (WP-25), and
    // VehicleBooking (Fleet plan B2, 2026-12-14), TelematicsRun and
    // VehiclePosition (Fleet plan T1/T5, 2026-12-15), and Document,
    // VehicleAssignment, FuelEntry and ServiceEntry (Logistics WP-14/WP-15,
    // 2026-12-15), each taking its vehicle's or driver's company.
    expect(CompanyScopeHelper::companyModels($plugin))->toHaveCount(12);
});

it('stamps the active company on every model that is not declared shared', function () use ($plugin, $shared) {
    expect(CompanyScopeHelper::unexpectedlyShared($plugin, $shared))->toBe([]);
});

it('keeps every model declared shared free of an automatic company', function () use ($shared) {
    expect(CompanyScopeHelper::unexpectedlyScoped($shared))->toBe([]);
});

it('lets every model declared shared hold no company', function () use ($shared) {
    expect(CompanyScopeHelper::withNonNullableCompanyColumn($shared))->toBe([]);
});
