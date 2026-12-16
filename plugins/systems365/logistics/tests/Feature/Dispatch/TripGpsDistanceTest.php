<?php

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Models\CompanySetting as FleetSetting;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\TelematicsFleetSync;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Jobs\FillTripDistance;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\FleetKpis;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Fleet plan T6 (D18): a completed trip's actual km come from the company's
 * GPS platform, stored apart from the odometer readings
 * (`actual_distance_km`), written once by FillTripDistance. Odometer
 * readings still win in the fleet figures.
 */
beforeEach(function () {
    LogisticsHelper::install();
});

function t6GpsCompany()
{
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    FleetSetting::forCompany($company->id)->forceFill([
        'telematics_provider' => TelematicsProvider::PILOT,
        'telematics_server'   => 'https://pilot-gps.africa',
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
        'telematics_options'  => ['api_version' => 'v3'],
    ])->save();

    return $company;
}

function t6CompletedTrip($company, array $overrides = []): Trip
{
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_agent_id' => '4411']);

    return Trip::create(array_merge([
        'company_id'      => $company->id,
        'vehicle_id'      => $vehicle->id,
        'state'           => TripState::COMPLETED,
        'actual_start_at' => '2026-12-01 08:00:00',
        'actual_end_at'   => '2026-12-01 15:00:00',
        'odometer_start'  => null,
        'odometer_end'    => null,
    ], $overrides));
}

function t6FakePilot(float $km): void
{
    Http::fake([
        'pilot-gps.africa/api/v3/auth/token'         => Http::response(['token' => 'tok', 'expires_in' => 3600, 'node_id' => 0]),
        'pilot-gps.africa/api/v3/vehicles/distance*' => Http::response(['code' => 0, 'msg' => 'OK', 'distance' => ['distance' => $km]]),
    ]);
}

it('queues the GPS distance when a trip is completed', function () {
    Queue::fake();

    $company = t6GpsCompany();
    $trip = t6CompletedTrip($company, ['state' => TripState::IN_PROGRESS, 'actual_end_at' => null]);

    CompanyHelper::actingAsCompanyUser($company, ['complete_logistics_trip']);

    app(DispatchService::class)->complete($trip);

    Queue::assertPushed(FillTripDistance::class, fn (FillTripDistance $job): bool => $job->tripId === $trip->id);
});

it('fills a completed trip\'s actual km from its vehicle\'s GPS agent, and only once', function () {
    $company = t6GpsCompany();
    $trip = t6CompletedTrip($company);

    t6FakePilot(182.36);
    (new FillTripDistance($trip->id))->handle(app(TelematicsFleetSync::class));

    expect((float) $trip->refresh()->actual_distance_km)->toBe(182.4);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v3/vehicles/distance')
        && $request['agent_id'] === '4411'
        && (int) $request['ts'] === CarbonImmutable::parse('2026-12-01 08:00:00')->getTimestamp());

    // A second delivery of the job asks nothing and changes nothing.
    t6FakePilot(999);
    (new FillTripDistance($trip->id))->handle(app(TelematicsFleetSync::class));

    expect((float) $trip->refresh()->actual_distance_km)->toBe(182.4);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/vehicles/distance'));
});

it('leaves the km empty for a trip that is not completed or a company without GPS', function () {
    $company = t6GpsCompany();
    $running = t6CompletedTrip($company, ['state' => TripState::IN_PROGRESS]);

    $plain = LogisticsHelper::enable(LogisticsHelper::company());
    $noGps = t6CompletedTrip($plain);

    t6FakePilot(50);
    (new FillTripDistance($running->id))->handle(app(TelematicsFleetSync::class));
    (new FillTripDistance($noGps->id))->handle(app(TelematicsFleetSync::class));

    expect($running->refresh()->actual_distance_km)->toBeNull()
        ->and($noGps->refresh()->actual_distance_km)->toBeNull();
    Http::assertNothingSent();
});

it('counts GPS km only for a trip without odometer readings', function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00'));

    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true, 'created_at' => '2026-01-01 00:00:00']);

    $base = ['company_id' => $company->id, 'vehicle_id' => $vehicle->id, 'state' => TripState::COMPLETED];

    // Odometer readings win over the GPS figure (100, not 500).
    Trip::create($base + ['actual_start_at' => '2026-06-02 08:00', 'actual_end_at' => '2026-06-02 12:00', 'odometer_start' => 1000, 'odometer_end' => 1100])
        ->forceFill(['actual_distance_km' => 500])->saveQuietly();
    // No readings: the GPS figure counts.
    Trip::create($base + ['actual_start_at' => '2026-06-04 08:00', 'actual_end_at' => '2026-06-04 12:00', 'odometer_start' => null, 'odometer_end' => null])
        ->forceFill(['actual_distance_km' => 42.5])->saveQuietly();
    // Neither: unmeasured, never 0 km.
    Trip::create($base + ['actual_start_at' => '2026-06-06 08:00', 'actual_end_at' => '2026-06-06 12:00', 'odometer_start' => null, 'odometer_end' => null]);

    CompanyHelper::actingAsCompanyUser($company, []);

    $row = app(FleetKpis::class)->forPeriod(CarbonImmutable::parse('2026-06-01'), CarbonImmutable::parse('2026-06-10'))['vehicles'][$vehicle->id];

    expect((float) $row['loaded_km'])->toBe(142.5)
        ->and($row['measured_trips'])->toBe(2)
        ->and($row['unmeasured_trips'])->toBe(1);
});

it('treats a vehicle driven on a finished trip as accounted for (VB12)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = t6CompletedTrip($company);
    $vehicle = Vehicle::withoutGlobalScopes()->find($trip->vehicle_id);

    $availability = app(VehicleAvailability::class);

    expect($availability->isAccountedFor($vehicle, CarbonImmutable::parse('2026-12-01 09:00'), CarbonImmutable::parse('2026-12-01 10:00')))->toBeTrue()
        ->and($availability->isAccountedFor($vehicle, CarbonImmutable::parse('2026-12-02 09:00'), CarbonImmutable::parse('2026-12-02 10:00')))->toBeFalse();
});
