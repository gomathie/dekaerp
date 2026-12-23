<?php

use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DriverResource\Pages\CreateDriver;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DriverResource\Pages\ListDrivers;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\CreateVehicle;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\ListVehicles;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;

require_once __DIR__.'/../Helpers/FleetHelper.php';

beforeEach(function () {
    FleetHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');
});

it('keeps vehicle registration numbers unique per company only', function () {
    $a = FleetHelper::enable(FleetHelper::company());
    $b = FleetHelper::enable(FleetHelper::company());

    Vehicle::factory()->create([
        'company_id'       => $a->id,
        'registration_no'  => 'KDA-001',
    ]);

    FilamentHelper::actingAsCompanyUser([$a, $b], ['view_any_fleet_vehicle', 'create_fleet_vehicle']);

    Livewire::test(CreateVehicle::class)
        ->assertOk()
        ->fillForm([
            'company_id'       => $a->id,
            'registration_no'  => 'KDA-001',
            'ownership'        => 'owned',
            'is_active'        => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['registration_no']);

    Livewire::test(CreateVehicle::class)
        ->assertOk()
        ->fillForm([
            'company_id'       => $b->id,
            'registration_no'  => 'KDA-001',
            'ownership'        => 'owned',
            'is_active'        => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Vehicle::withoutGlobalScopes()->where('registration_no', 'KDA-001')->count())->toBe(2);
});

it('adds a driver with only a name and phone', function () {
    // User, 2026-12-23: a driver is added without an employee or contact;
    // the link stays optional for self-drive and the Logistics driver app.
    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser([$company], ['view_any_fleet_driver', 'create_fleet_driver']);

    Livewire::test(CreateDriver::class)
        ->assertOk()
        ->fillForm([
            'company_id' => $company->id,
            'name'       => 'Kofi Mensah',
            'phone'      => '+233244000222',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $driver = Driver::withoutGlobalScopes()->where('name', 'Kofi Mensah')->firstOrFail();

    expect($driver->company_id)->toBe($company->id)
        ->and($driver->employee_id)->toBeNull()
        ->and($driver->partner_id)->toBeNull();
});

it('marks expired and soon-expiring driver licences at the 30 day boundary', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    $expired = Driver::factory()->create([
        'company_id'          => $company->id,
        'license_expires_at'  => now()->subDay()->toDateString(),
    ]);
    $boundary = Driver::factory()->create([
        'company_id'          => $company->id,
        'license_expires_at'  => now()->addDays(30)->toDateString(),
    ]);
    $clear = Driver::factory()->create([
        'company_id'          => $company->id,
        'license_expires_at'  => now()->addDays(31)->toDateString(),
    ]);

    expect($expired->isLicenseExpired())->toBeTrue()
        ->and($expired->licenseExpiresWithin(30))->toBeFalse()
        ->and($boundary->isLicenseExpired())->toBeFalse()
        ->and($boundary->licenseExpiresWithin(30))->toBeTrue()
        ->and($clear->licenseExpiresWithin(30))->toBeFalse();

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_driver', 'update_fleet_driver']);

    Livewire::test(ListDrivers::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$expired, $boundary, $clear])
        ->assertCanRenderTableColumn('license_expires_at')
        ->assertCanRenderTableColumn('license_number');

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_driver']);

    Livewire::test(ListDrivers::class)
        ->assertOk()
        ->assertTableColumnHidden('license_number');
});

it('isolates fleet records by company', function () {
    $a = FleetHelper::enable(FleetHelper::company());
    $b = FleetHelper::enable(FleetHelper::company());

    $myVehicle = Vehicle::factory()->create(['company_id' => $a->id]);
    $theirVehicle = Vehicle::factory()->create(['company_id' => $b->id]);
    $myDriver = Driver::factory()->create(['company_id' => $a->id]);
    $theirDriver = Driver::factory()->create(['company_id' => $b->id]);

    FilamentHelper::actingAsCompanyUser($a, ['view_any_fleet_vehicle', 'view_any_fleet_driver']);

    Livewire::test(ListVehicles::class)
        ->assertCanSeeTableRecords([$myVehicle])
        ->assertCanNotSeeTableRecords([$theirVehicle]);

    Livewire::test(ListDrivers::class)
        ->assertCanSeeTableRecords([$myDriver])
        ->assertCanNotSeeTableRecords([$theirDriver]);
});
