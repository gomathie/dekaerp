<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\OdometerHistory;
use Systems365\Fleet\Services\VehicleLogService;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * WP-15 (docs/planned/07-logistics-plan.md): fuel and service log (O2),
 * odometer history (O3) and CO2 (O14), on Fleet's own. Booking the cost as
 * a Logistics expense is pinned in logistics Reports/VehicleCostsTest.
 */
beforeEach(function () {
    FleetHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));
});

function expectLogRefusal(Closure $call, string $message): void
{
    try {
        $call();
    } catch (ValidationException $exception) {
        expect(collect($exception->errors())->flatten()->all())->toContain($message);

        return;
    }

    test()->fail('Expected a refusal with: '.$message);
}

it('records fuel on the vehicle\'s company and works out its CO2', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    $entry = app(VehicleLogService::class)->recordFuel([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => '2026-06-14 08:00',
        'fuel_type'  => FuelType::DIESEL->value,
        'litres'     => 100,
        'amount'     => 1200,
        'odometer'   => 10500,
    ]);

    // Diesel: 2.68 kg of CO2 per litre.
    expect($entry->company_id)->toBe($company->id)
        ->and($entry->co2Kg())->toBe(268.0)
        ->and($entry->expense_id)->toBeNull();
});

it('refuses an odometer reading lower than the last one', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry', 'create_fleet_service::entry']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $service = app(VehicleLogService::class);

    $service->recordService([
        'vehicle_id'  => $vehicle->id,
        'serviced_at' => '2026-06-10',
        'description' => 'Oil change',
        'amount'      => 300,
        'odometer'    => 12000,
    ]);

    expectLogRefusal(fn () => $service->recordFuel([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => '2026-06-14 08:00',
        'fuel_type'  => 'diesel',
        'litres'     => 40,
        'amount'     => 480,
        'odometer'   => 11950,
    ]), 'The odometer reading 11,950.0 km is lower than the last reading, 12,000.0 km on Jun 10, 2026 (Service). Check the number.');

    expect(FuelEntry::query()->count())->toBe(0);

    // A reading dated before the service is compared only with what came before it.
    $service->recordFuel([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => '2026-06-01 08:00',
        'fuel_type'  => 'diesel',
        'litres'     => 40,
        'amount'     => 480,
        'odometer'   => 11800,
    ]);

    expect(app(OdometerHistory::class)->timeline($vehicle)->pluck('km')->all())->toBe([12000.0, 11800.0]);
});

it('refuses a fuel entry for a vehicle of another company', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $foreign = Vehicle::factory()->create(['company_id' => $other->id]);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry']);

    expectLogRefusal(fn () => app(VehicleLogService::class)->recordFuel([
        'vehicle_id' => $foreign->id,
        'fuel_type'  => 'diesel',
        'litres'     => 40,
        'amount'     => 480,
    ]), 'Choose a vehicle first.');
});

it('refuses a receipt path that was not stored by fleet', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_service::entry']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    expectLogRefusal(fn () => app(VehicleLogService::class)->recordService([
        'vehicle_id'   => $vehicle->id,
        'serviced_at'  => '2026-06-10',
        'description'  => 'Brakes',
        'amount'       => 300,
        'receipt_path' => '../../.env',
    ]), 'Upload a PDF, JPEG, PNG or WebP file of at most 10 MB.');

    expect(ServiceEntry::query()->count())->toBe(0);
});

it('refuses to delete an entry booked as an expense', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $entry = FuelEntry::factory()->create(['vehicle_id' => Vehicle::factory()->create(['company_id' => $company->id])->id]);

    FuelEntry::withoutGlobalScopes()->whereKey($entry->id)->update(['expense_id' => 999]);

    expectLogRefusal(fn () => $entry->refresh()->delete(), 'This entry is booked as a Logistics expense, so it cannot be deleted here.');

    expect(FuelEntry::withoutGlobalScopes()->whereKey($entry->id)->exists())->toBeTrue();
});
