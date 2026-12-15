<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Services\Imports\DriverImport;
use Systems365\Fleet\Services\Imports\VehicleImport;
use Systems365\Support\Services\SpreadsheetImport;

require_once __DIR__.'/../Helpers/FleetHelper.php';

beforeEach(function () {
    FleetHelper::install();
});

function fleetImportFile(array $headings, array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'fleet-import-test-');
    $handle = fopen($path, 'w');

    foreach (array_merge([$headings], $rows) as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);

    return $path;
}

it('imports drivers from the DEKA template and skips a licence already in the company', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_driver']);

    $file = fleetImportFile(array_keys(DriverImport::columns()), [
        ['Kwame Boateng', '+233 24 555 0101', 'GH-DL-1', 'C', '2027-06-30', 'yes'],
        ['Amina Phiri', '', 'ZM-2', '', '', 'no'],
    ]);

    $first = (new DriverImport($company->id))->import($file, ExcelFormat::CSV);
    $second = (new DriverImport($company->id))->import($file, ExcelFormat::CSV);

    $kwame = Driver::withoutGlobalScopes()->where('license_number', 'GH-DL-1')->firstOrFail();

    expect($first)->toBe(['created' => 2, 'skipped' => 0, 'errors' => []])
        ->and($second['created'])->toBe(0)
        ->and($second['errors'][0])->toBe(__('fleet::imports.errors.duplicate-licence', ['row' => 2, 'licence' => 'GH-DL-1']))
        ->and($kwame->company_id)->toBe($company->id)
        ->and($kwame->phone)->toBe('+233 24 555 0101')
        ->and($kwame->license_expires_at->toDateString())->toBe('2027-06-30')
        ->and(Driver::withoutGlobalScopes()->where('license_number', 'ZM-2')->value('is_active'))->toBeFalse();
});

it('reads an ERPNext driver export through its own headings', function () {
    $company = FleetHelper::enable(FleetHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_driver']);

    $result = (new DriverImport($company->id))->import(
        fleetImportFile(['Full Name *', 'Cellphone Number', 'License Number', 'Expiry Date', 'Status'], [['Kofi Mensah', '+233 20 000 0000', 'GH-9', '2028-01-31', 'Active']]),
        ExcelFormat::CSV,
        SpreadsheetImport::SOURCE_ERPNEXT,
    );

    expect($result['created'])->toBe(1)
        ->and(Driver::withoutGlobalScopes()->where('name', 'Kofi Mensah')->value('phone'))->toBe('+233 20 000 0000');
});

it('imports vehicles as bookable, with their type, and refuses a registration already used', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $truck = VehicleType::withoutGlobalScopes()->create(['name' => 'Truck', 'company_id' => $company->id]);

    Vehicle::withoutGlobalScopes()->create(['registration_no' => 'GT-1', 'company_id' => $company->id]);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_vehicle']);

    $result = (new VehicleImport($company->id))->import(fleetImportFile(
        ['registration_no', 'name', 'vehicle_type', 'capacity_kg'],
        [['gt-1', 'Old', '', ''], ['GT-2', 'Isuzu NQR', 'truck', '8000'], ['GT-3', 'Bus', 'Spaceship', '']],
    ), ExcelFormat::CSV);

    $vehicle = Vehicle::withoutGlobalScopes()->where('registration_no', 'GT-2')->firstOrFail();

    expect($result['created'])->toBe(1)
        ->and($result['errors'])->toBe([
            __('fleet::imports.errors.duplicate-registration', ['row' => 2, 'registration' => 'gt-1']),
            __('fleet::imports.errors.unknown-vehicle-type', ['row' => 4, 'type' => 'Spaceship']),
        ])
        ->and($vehicle->vehicle_type_id)->toBe($truck->id)
        ->and($vehicle->is_bookable)->toBeTrue()
        ->and((float) $vehicle->capacity_kg)->toBe(8000.0);
});

it('refuses a fleet import without the create permission, or into a company the user is not in', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $file = fleetImportFile(['registration_no'], [['GT-9']]);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle']);

    expect(fn () => (new VehicleImport($company->id))->import($file, ExcelFormat::CSV))->toThrow(AuthorizationException::class);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_vehicle']);

    expect(fn () => (new VehicleImport($other->id))->import($file, ExcelFormat::CSV))->toThrow(AuthorizationException::class)
        ->and(Vehicle::withoutGlobalScopes()->where('registration_no', 'GT-9')->exists())->toBeFalse();
});

it('lets another package add columns and a step after each imported row', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $seen = [];

    DriverImport::extend('test-documents', [
        'medical_expires_at' => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2027-01-01', '']],
    ], function (Model $driver, array $attributes) use (&$seen): void {
        $seen[$driver->name] = $attributes['medical_expires_at'];
    });

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_driver']);

    (new DriverImport($company->id))->import(fleetImportFile(['name', 'medical_expires_at'], [['Esi', '2027-01-01']]), ExcelFormat::CSV);

    expect(array_keys(DriverImport::allColumns()))->toContain('medical_expires_at')
        ->and($seen)->toBe(['Esi' => '2027-01-01']);

    DriverImport::extend('test-documents', [], fn () => null);
});
