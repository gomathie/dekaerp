<?php

use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\CreateVehicle;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\EditVehicle;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\PilotClient;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan B1, VB11 (user, 2026-12-05): staff may book only vehicles a
 * manager ticked Bookable. One entered by hand starts bookable; one brought
 * in from the GPS platform does not, because a GPS account also lists lorries
 * and generators. The sync never changes the flag.
 */
beforeEach(function () {
    FleetHelper::install();
});

function pilotSettingsFor(int $companyId): CompanySetting
{
    $settings = CompanySetting::forCompany($companyId);
    $settings->fill([
        'telematics_provider' => TelematicsProvider::PILOT,
        'telematics_server'   => 'https://pilot.example.test',
        'telematics_username' => 'fleet-user',
        'telematics_password' => 'fleet-secret',
    ]);

    return $settings;
}

it('starts a vehicle entered by hand bookable, and saves the switch from the form', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser([$company], ['view_any_fleet_vehicle', 'create_fleet_vehicle', 'update_fleet_vehicle', 'view_fleet_vehicle']);

    Livewire::test(CreateVehicle::class)
        ->assertFormSet(['is_bookable' => true])
        ->fillForm([
            'company_id'      => $company->id,
            'registration_no' => 'GT-1001-26',
            'ownership'       => 'owned',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $vehicle = Vehicle::query()->where('registration_no', 'GT-1001-26')->firstOrFail();

    expect($vehicle->is_bookable)->toBeTrue();

    Livewire::test(EditVehicle::class, ['record' => $vehicle->getKey()])
        ->fillForm(['is_bookable' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($vehicle->fresh()->is_bookable)->toBeFalse()
        ->and(Vehicle::query()->bookable()->whereKey($vehicle->getKey())->exists())->toBeFalse();
});

it('brings GPS vehicles in not bookable and never changes a manager\'s choice on the next sync', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    // The sync runs from Fleet settings, started by a member of the company.
    FilamentHelper::actingAsCompanyUser([$company], ['page_fleet_manage_settings']);

    Http::fake([
        'pilot.example.test/*' => Http::response([
            ['PLATE' => 'GR-2201-26', 'NAME' => 'Pool car', 'IMEI' => '350000000000001'],
            ['PLATE' => 'GR-2202-26', 'NAME' => 'Water tanker', 'IMEI' => '350000000000002'],
        ]),
    ]);

    app(PilotClient::class)->syncFleet($company, pilotSettingsFor($company->id));

    $poolCar = Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->where('registration_no', 'GR-2201-26')->firstOrFail();
    $tanker = Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->where('registration_no', 'GR-2202-26')->firstOrFail();

    expect($poolCar->is_bookable)->toBeFalse()
        ->and($tanker->is_bookable)->toBeFalse();

    $poolCar->forceFill(['is_bookable' => true])->save();

    app(PilotClient::class)->syncFleet($company, pilotSettingsFor($company->id));

    expect($poolCar->fresh()->is_bookable)->toBeTrue()
        ->and($tanker->fresh()->is_bookable)->toBeFalse();
});

it('leaves an inactive vehicle out of the bookable ones even when ticked', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    $active = Vehicle::factory()->create(['company_id' => $company->id, 'is_bookable' => true, 'is_active' => true]);
    $archived = Vehicle::factory()->create(['company_id' => $company->id, 'is_bookable' => true, 'is_active' => false]);

    $ids = Vehicle::withoutGlobalScopes()->where('company_id', $company->id)->bookable()->pluck('id')->all();

    expect($ids)->toContain($active->getKey())
        ->not->toContain($archived->getKey());
});
