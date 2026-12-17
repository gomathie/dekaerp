<?php

use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Models\PackageType;
use Systems365\Logistics\Models\ServiceType;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

$plugin = 'logistics';

$shared = [
    ServiceType::class,
    PackageType::class,
    ExpenseCategory::class,
];

beforeEach(function () {
    LogisticsHelper::install();
});

it('finds the models of this plugin that opt into company scoping', function () use ($plugin) {
    // 13 since F0: Vehicle, Driver and VehicleType moved to Fleet, which has
    // its own invariants test. 14 since WP-16: TrackingLink (the public
    // tracking page's link, company of its shipment); 17 since WP-19:
    // RateCard, RateLine and RateZone; 22 since plan 13: trip loads, stop
    // lines, vehicle locations, van-sale links and offline submissions.
    expect(CompanyScopeHelper::companyModels($plugin))->toHaveCount(22);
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
