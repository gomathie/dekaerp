<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Systems365\Fleet\Contracts\TelematicsDriver;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Filament\OverviewCard;
use Systems365\Fleet\Jobs\SyncTelematics;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehiclePosition;
use Systems365\Fleet\Services\TelematicsFleetSync;
use Systems365\Fleet\Services\TelematicsPositions;
use Systems365\Fleet\Services\VehicleBookingService;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan T1/T5 and VB12: D21's sync rules for every platform, the queued
 * sync, the stored positions and the "moved with no booking or trip"
 * warning.
 */
beforeEach(function () {
    FleetHelper::install();
    Cache::flush();
});

/**
 * A platform answering fixed rows, so the rules are tested apart from HTTP.
 */
function fakeGps(array $vehicles = [], array $positions = []): TelematicsDriver
{
    return new class($vehicles, $positions) implements TelematicsDriver
    {
        public function __construct(public array $rows, public array $points) {}

        public function testConnection(): bool
        {
            return true;
        }

        public function vehicles(): array
        {
            return $this->rows;
        }

        public function positions(): array
        {
            return $this->points;
        }

        public function distance(Vehicle $vehicle, $from, $until): ?float
        {
            return null;
        }

        public function capabilities(): array
        {
            return [self::CAPABILITY_VEHICLES, self::CAPABILITY_POSITIONS];
        }
    };
}

function gpsRow(array $values): array
{
    return $values + ['device_ref' => null, 'agent_id' => null, 'plate' => null, 'name' => null, 'latitude' => null, 'longitude' => null, 'located_at' => null, 'odometer_km' => null];
}

function gpsPoint(string $device, float $lat, float $lng, string $at): array
{
    return ['device_ref' => $device, 'agent_id' => null, 'latitude' => $lat, 'longitude' => $lng, 'located_at' => Carbon::parse($at), 'speed_kmh' => null];
}

function savedGps(int $companyId): CompanySetting
{
    $settings = CompanySetting::forCompany($companyId);
    $settings->forceFill([
        'telematics_provider' => TelematicsProvider::PILOT,
        'telematics_server'   => 'https://pilot.example.test',
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
    ])->save();

    return $settings;
}

it('matches the device id before the plate, and only within the company', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());

    $mine = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'OLD-PLATE', 'telematics_device_ref' => 'IMEI-1']);
    $theirs = Vehicle::factory()->create(['company_id' => $other->id, 'registration_no' => 'GR-77-26', 'telematics_device_ref' => 'IMEI-2', 'name' => 'Theirs']);

    $result = app(TelematicsFleetSync::class)->syncFleet($company->id, CompanySetting::forCompany($company->id), fakeGps([
        gpsRow(['device_ref' => 'IMEI-1', 'plate' => 'NEW-PLATE', 'name' => 'Renamed']),
        gpsRow(['device_ref' => 'IMEI-2', 'plate' => 'GR-77-26', 'name' => 'Mine now?']),
    ]));

    expect($mine->fresh()->registration_no)->toBe('NEW-PLATE')
        ->and($mine->fresh()->name)->toBe('Renamed')
        // Another company's vehicle with the same device is never matched.
        ->and($theirs->fresh()->name)->toBe('Theirs')
        ->and(Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->where('registration_no', 'GR-77-26')->exists())->toBeTrue()
        ->and($result)->toMatchArray(['created' => 1, 'updated' => 1, 'skipped' => 0, 'missing' => 0]);
});

/**
 * Inverted at merge, 2026-12-15: the slice made an unlisted GPS vehicle
 * inactive, and nothing ever turned it back on. One partial platform reply
 * would have taken working vehicles off booking and dispatch for good. The
 * sync now only counts them; a manager decides.
 */
it('counts a GPS vehicle no longer on the platform and leaves it active, and ignores hand-entered vehicles', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    $listed = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => 'IMEI-1']);
    $gone = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => 'IMEI-9']);
    $byHand = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => null, 'telematics_agent_id' => null]);

    $result = app(TelematicsFleetSync::class)->syncFleet($company->id, CompanySetting::forCompany($company->id), fakeGps([
        gpsRow(['device_ref' => 'IMEI-1', 'plate' => $listed->registration_no]),
    ]));

    expect($gone->fresh())->not->toBeNull()
        ->and($gone->fresh()->is_active)->toBeTrue()
        ->and($listed->fresh()->is_active)->toBeTrue()
        ->and($byHand->fresh()->is_active)->toBeTrue()
        ->and($result['missing'])->toBe(1);
});

it('keeps every vehicle active when the platform returns an empty list', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => 'IMEI-1']);

    app(TelematicsFleetSync::class)->syncFleet($company->id, CompanySetting::forCompany($company->id), fakeGps([]));

    expect($vehicle->fresh()->is_active)->toBeTrue();
});

it('records each run with its counts, and a failure with a safe message only', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $settings = savedGps($company->id);
    Log::spy();

    app(TelematicsFleetSync::class)->syncFleet($company->id, $settings, fakeGps([gpsRow(['device_ref' => 'X', 'plate' => 'GR-1-26'])]));

    $done = TelematicsRun::withoutGlobalScopes()->where('company_id', $company->id)->latest('id')->first();

    expect($done->status)->toBe(TelematicsRun::STATUS_DONE)
        ->and($done->counts)->toMatchArray(['created' => 1]);

    Http::fake(['pilot.example.test/*' => Http::response('password fleet-secret rejected', 500)]);

    expect(fn () => app(TelematicsFleetSync::class)->syncFleet($company->id, $settings))
        ->toThrow(TelematicsException::class);

    $failed = TelematicsRun::withoutGlobalScopes()->where('company_id', $company->id)->latest('id')->first();

    expect($failed->status)->toBe(TelematicsRun::STATUS_FAILED)
        ->and($failed->error_reason)->toBe(TelematicsException::HTTP_ERROR)
        ->and(json_encode($failed->toArray()))->not->toContain('fleet-secret')->not->toContain('fleet-user');

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message, array $context): bool => ! str_contains(json_encode($context), 'fleet-secret'));
});

it('queues one sync per company with Fleet on and a GPS platform, and prunes old positions daily', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $without = FleetHelper::enable(FleetHelper::company());
    savedGps($company->id);
    Queue::fake();

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $old = VehiclePosition::query()->create(['vehicle_id' => $vehicle->id, 'latitude' => 5.6, 'longitude' => -0.2, 'located_at' => now()->subDays(TelematicsPositions::RETENTION_DAYS + 1)]);
    $recent = VehiclePosition::query()->create(['vehicle_id' => $vehicle->id, 'latitude' => 5.6, 'longitude' => -0.2, 'located_at' => now()->subDay()]);

    $this->artisan('fleet:telematics-sync')->assertSuccessful();
    $this->artisan('fleet:telematics-sync --positions')->assertSuccessful();

    Queue::assertPushed(SyncTelematics::class, fn (SyncTelematics $job): bool => $job->companyId === $company->id && $job->kind === TelematicsRun::KIND_FLEET);
    Queue::assertPushed(SyncTelematics::class, fn (SyncTelematics $job): bool => $job->companyId === $company->id && $job->kind === TelematicsRun::KIND_POSITIONS);
    Queue::assertNotPushed(SyncTelematics::class, fn (SyncTelematics $job): bool => $job->companyId === $without->id);

    expect(VehiclePosition::withoutGlobalScopes()->whereKey($old->id)->exists())->toBeFalse()
        ->and(VehiclePosition::withoutGlobalScopes()->whereKey($recent->id)->exists())->toBeTrue();
});

it('skips the queued sync of a company that has Fleet off', function () {
    $company = FleetHelper::company();
    savedGps($company->id);
    Http::fake();

    (new SyncTelematics($company->id))->handle();

    Http::assertNothingSent();
    expect(TelematicsRun::withoutGlobalScopes()->where('company_id', $company->id)->exists())->toBeFalse();
});

it('stores positions once, updates the last position, and never creates a vehicle from a position', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => 'IMEI-1']);

    $points = [gpsPoint('IMEI-1', 5.6, -0.2, '2026-12-15 08:00'), gpsPoint('IMEI-UNKNOWN', 5.0, -0.1, '2026-12-15 08:00')];

    $first = app(TelematicsPositions::class)->store($company->id, $points);
    $again = app(TelematicsPositions::class)->store($company->id, $points);

    expect($first)->toMatchArray(['stored' => 1, 'unmatched' => 1])
        ->and($again['stored'])->toBe(0)
        ->and(VehiclePosition::withoutGlobalScopes()->where('vehicle_id', $vehicle->id)->count())->toBe(1)
        ->and(VehiclePosition::withoutGlobalScopes()->first()->company_id)->toBe($company->id)
        ->and((float) $vehicle->fresh()->last_latitude)->toBe(5.6)
        ->and(Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);
});

it('warns when GPS shows a vehicle moving with no booking or trip, and only then', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'telematics_device_ref' => 'IMEI-1']);
    $positions = app(TelematicsPositions::class);

    // The first position has nothing to compare with; a wander of a few
    // metres while parked is not a move.
    $positions->store($company->id, [gpsPoint('IMEI-1', 5.6000, -0.2000, now()->subHours(6)->toDateTimeString())]);
    $positions->store($company->id, [gpsPoint('IMEI-1', 5.6001, -0.2001, now()->subHours(5)->toDateTimeString())]);

    expect(VehiclePosition::withoutGlobalScopes()->where('without_cover', true)->count())->toBe(0);

    // A drive of about 11 km with nothing booked: a warning.
    $result = $positions->store($company->id, [gpsPoint('IMEI-1', 5.7000, -0.2000, now()->subHours(4)->toDateTimeString())]);

    expect($result['without_cover'])->toBe(1)
        ->and($positions->vehiclesWithoutCover($company->id))->toBe(1);

    // A drive inside an approved booking is accounted for.
    VehicleBooking::factory()->approved()->create([
        'company_id' => $company->id,
        'vehicle_id' => $vehicle->id,
        'starts_at'  => now()->subHours(4),
        'ends_at'    => now()->subHours(1),
    ]);

    $covered = $positions->store($company->id, [gpsPoint('IMEI-1', 5.6000, -0.2000, now()->subHours(2)->toDateTimeString())]);

    expect($covered['without_cover'])->toBe(0);
});

it('shows vehicles that moved with no booking or trip to booking reviewers only', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    VehiclePosition::query()->create(['vehicle_id' => $vehicle->id, 'latitude' => 5.6, 'longitude' => -0.2, 'located_at' => now()->subDay(), 'without_cover' => true]);

    FilamentHelper::actingAsCompanyUser([$company], ['view_any_fleet_vehicle']);

    expect(OverviewCard::attention())->toBe([]);

    FilamentHelper::actingAsCompanyUser([$company], [VehicleBookingService::PERMISSION_MANAGE, 'view_any_fleet_vehicle::booking', 'view_any_fleet_vehicle']);

    $moved = collect(OverviewCard::attention())->firstWhere('count', 1);

    expect($moved)->not->toBeNull()
        ->and($moved['label'])->toBe(trans_choice('fleet::filament/overview-card.attention-moved', 1, ['count' => 1]))
        ->and($moved['tone'])->toBe('warning');
});

it('lets only a member holding the Fleet settings permission start a sync', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());

    $user = FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);

    expect(app(TelematicsFleetSync::class)->mayManage($user, $company->id))->toBeTrue()
        // A global permission is true for every company id; membership is the boundary.
        ->and(app(TelematicsFleetSync::class)->mayManage($user, $other->id))->toBeFalse();

    $without = FilamentHelper::actingAsCompanyUser([$company], []);

    expect(app(TelematicsFleetSync::class)->mayManage($without, $company->id))->toBeFalse();
});
