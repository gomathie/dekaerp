<?php

use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Fleet\Enums\DowntimeReason;
use Systems365\Fleet\Exceptions\FleetNotEnabledException;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\ViewVehicle;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleDowntime;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Fleet\Services\VehicleDowntimeService;
use Systems365\Fleet\Support\FleetAccess;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * WP-25 (docs/planned/07-logistics-plan.md §6c, K3): off-the-road periods
 * are written only by VehicleDowntimeService and read only through
 * VehicleAvailability.
 */
beforeEach(function () {
    FleetHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));
});

function downtimeVehicle($company): Vehicle
{
    return Vehicle::factory()->create([
        'company_id' => $company->id,
        'is_active'  => true,
    ]);
}

/**
 * Asserts the closure fails validation with exactly this message.
 */
function expectDowntimeRefusal(Closure $call, string $message): void
{
    try {
        $call();
    } catch (ValidationException $exception) {
        expect(collect($exception->errors())->flatten()->all())->toContain($message);

        return;
    }

    test()->fail('Expected the downtime service to refuse with: '.$message);
}

it('opens and closes an off-the-road period under the vehicle company with who did it', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $user = FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);

    $service = app(VehicleDowntimeService::class);

    $period = $service->takeOffTheRoad($vehicle, [
        'starts_at' => '2026-06-14 08:00',
        'reason'    => DowntimeReason::ACCIDENT->value,
        'notes'     => 'Front axle',
    ]);

    expect($period->company_id)->toBe($company->id)
        ->and($period->creator_id)->toBe($user->id)
        ->and($period->reason)->toBe(DowntimeReason::ACCIDENT)
        ->and($period->ends_at)->toBeNull()
        ->and(app(VehicleAvailability::class)->isOffTheRoad($vehicle))->toBeTrue();

    $closed = $service->backInService($vehicle, ['ends_at' => '2026-06-15 09:00']);

    expect($closed->id)->toBe($period->id)
        ->and($closed->ends_at->format('Y-m-d H:i'))->toBe('2026-06-15 09:00')
        ->and($closed->ended_by_id)->toBe($user->id)
        ->and(app(VehicleAvailability::class)->isOffTheRoad($vehicle))->toBeFalse();
});

it('files the period under the vehicle company, not the session company', function () {
    $a = FleetHelper::enable(FleetHelper::company());
    $b = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser([$a, $b], ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    $vehicle = downtimeVehicle($b);

    $period = app(VehicleDowntimeService::class)->takeOffTheRoad($vehicle, [
        'reason' => DowntimeReason::REPAIR->value,
    ]);

    expect(VehicleDowntime::withoutGlobalScopes()->find($period->id)->company_id)->toBe($b->id);
});

it('refuses a second open period for the same vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);
    $service = app(VehicleDowntimeService::class);

    $service->takeOffTheRoad($vehicle, ['reason' => DowntimeReason::REPAIR->value]);

    expectDowntimeRefusal(
        fn () => $service->takeOffTheRoad($vehicle, ['reason' => DowntimeReason::SERVICE->value]),
        'This vehicle is already off the road. Put it back in service first.',
    );

    expect(VehicleDowntime::query()->where('vehicle_id', $vehicle->id)->count())->toBe(1);
});

it('refuses a start or an end in the future', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);
    $service = app(VehicleDowntimeService::class);

    expectDowntimeRefusal(
        fn () => $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-16 08:00', 'reason' => 'repair']),
        'An off-the-road period cannot start in the future.',
    );

    $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-14 08:00', 'reason' => 'repair']);

    expectDowntimeRefusal(
        fn () => $service->backInService($vehicle, ['ends_at' => '2026-06-16 08:00']),
        'A vehicle cannot be back in service in the future.',
    );
});

it('refuses an end before the start and a close with nothing open', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);
    $service = app(VehicleDowntimeService::class);

    expectDowntimeRefusal(
        fn () => $service->backInService($vehicle),
        'This vehicle is not off the road.',
    );

    $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-14 08:00', 'reason' => 'repair']);

    expect(fn () => $service->backInService($vehicle, ['ends_at' => '2026-06-13 08:00']))
        ->toThrow(ValidationException::class);

    expect(VehicleDowntime::query()->open()->where('vehicle_id', $vehicle->id)->count())->toBe(1);
});

it('refuses a start inside an earlier period of the vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);
    $service = app(VehicleDowntimeService::class);

    $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-10 08:00', 'reason' => 'repair']);
    $service->backInService($vehicle, ['ends_at' => '2026-06-12 08:00']);

    expectDowntimeRefusal(
        fn () => $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-11 08:00', 'reason' => 'repair']),
        'This start falls inside an earlier off-the-road period of this vehicle.',
    );

    // Starting exactly when the last one ended is not an overlap: periods are half-open.
    $service->takeOffTheRoad($vehicle, ['starts_at' => '2026-06-12 08:00', 'reason' => 'service']);

    expect(VehicleDowntime::query()->where('vehicle_id', $vehicle->id)->count())->toBe(2);
});

it('refuses a reason that is not one of the listed reasons', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    expectDowntimeRefusal(
        fn () => app(VehicleDowntimeService::class)->takeOffTheRoad(downtimeVehicle($company), ['reason' => 'holiday']),
        'Choose why the vehicle is off the road.',
    );
});

it('refuses a user who may not update the vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle']);

    expect(fn () => app(VehicleDowntimeService::class)->takeOffTheRoad(downtimeVehicle($company), ['reason' => 'repair']))
        ->toThrow(AuthorizationException::class);

    expect(VehicleDowntime::query()->count())->toBe(0);
});

it('refuses a vehicle of a company the user is not a member of', function () {
    $mine = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $foreign = downtimeVehicle($other);

    FilamentHelper::actingAsCompanyUser($mine, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    // The policy alone would pass: the role is global. Membership refuses it.
    expectDowntimeRefusal(
        fn () => app(VehicleDowntimeService::class)->takeOffTheRoad($foreign, ['reason' => 'repair']),
        'This vehicle belongs to a company you are not a member of.',
    );

    expect(VehicleDowntime::withoutGlobalScopes()->where('vehicle_id', $foreign->id)->count())->toBe(0);
});

it('refuses a company that has Fleet switched off', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);

    FleetHelper::disable($company);
    FleetAccess::flush();

    expect(fn () => app(VehicleDowntimeService::class)->takeOffTheRoad($vehicle, ['reason' => 'repair']))
        ->toThrow(FleetNotEnabledException::class);
});

it('treats a period as half-open and merges overlapping periods', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);

    // Written directly: two overlapping rows can only come from old data,
    // and the reader must not count the overlap twice.
    VehicleDowntime::factory()->create([
        'vehicle_id' => $vehicle->id,
        'starts_at'  => '2026-06-01 00:00',
        'ends_at'    => '2026-06-02 00:00',
        'reason'     => DowntimeReason::REPAIR,
    ]);
    VehicleDowntime::factory()->create([
        'vehicle_id' => $vehicle->id,
        'starts_at'  => '2026-06-01 12:00',
        'ends_at'    => '2026-06-02 12:00',
        'reason'     => DowntimeReason::SERVICE,
    ]);

    $availability = app(VehicleAvailability::class);

    expect($availability->isOffTheRoad($vehicle, CarbonImmutable::parse('2026-06-01 00:00')))->toBeTrue()
        ->and($availability->isOffTheRoad($vehicle, CarbonImmutable::parse('2026-06-02 12:00')))->toBeFalse()
        ->and($availability->isOffTheRoad($vehicle, CarbonImmutable::parse('2026-05-31 23:59')))->toBeFalse();

    $intervals = $availability->intervals(
        [$vehicle->id],
        CarbonImmutable::parse('2026-06-01 06:00'),
        CarbonImmutable::parse('2026-06-03 00:00'),
    );

    expect($intervals[$vehicle->id])->toHaveCount(1)
        ->and(VehicleAvailability::seconds($intervals[$vehicle->id]))->toBe(30 * 3600);
});

it('takes a vehicle off the road and back from its page', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_fleet_vehicle', 'view_fleet_vehicle', 'update_fleet_vehicle',
    ]);
    $vehicle = downtimeVehicle($company);

    Livewire::test(ViewVehicle::class, ['record' => $vehicle->getRouteKey()])
        ->callAction('offTheRoad', data: [
            'starts_at' => '2026-06-15 08:00:00',
            'reason'    => DowntimeReason::SERVICE->value,
        ])
        ->assertHasNoActionErrors();

    expect(app(VehicleAvailability::class)->isOffTheRoad($vehicle))->toBeTrue();

    Livewire::test(ViewVehicle::class, ['record' => $vehicle->getRouteKey()])
        ->assertActionHidden('offTheRoad')
        ->callAction('backInService', data: ['ends_at' => '2026-06-15 11:00:00'])
        ->assertHasNoActionErrors();

    expect(app(VehicleAvailability::class)->isOffTheRoad($vehicle))->toBeFalse();
});

it('hides the off-the-road actions from a user who may only view the vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'view_fleet_vehicle']);
    $vehicle = downtimeVehicle($company);

    Livewire::test(ViewVehicle::class, ['record' => $vehicle->getRouteKey()])
        ->assertActionHidden('offTheRoad')
        ->assertActionHidden('backInService');
});
