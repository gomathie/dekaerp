<?php

use Illuminate\Auth\Access\AuthorizationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\Imports\OpeningShipmentImport;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Filament\SpreadsheetImportTemplate;
use Systems365\Support\Services\SpreadsheetImport;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

/**
 * @param  array<int, array<int, string>>  $rows
 */
function openingImportFile(array $headings, array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'opening-import-test-');
    $handle = fopen($path, 'w');

    foreach (array_merge([$headings], $rows) as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);

    return $path;
}

function runOpeningImport(int $companyId, array $headings, array $rows, string $source = SpreadsheetImport::SOURCE_DEKA): array
{
    return (new OpeningShipmentImport($companyId))->import(openingImportFile($headings, $rows), ExcelFormat::CSV, $source);
}

it('opens running jobs at their current state, marked opening, with a system event', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $customer = Partner::factory()->create(['company_id' => $company->id, 'name' => 'Acme Industries Ltd']);

    FilamentHelper::actingAsCompanyUser($company, ['create_opening_logistics_shipment']);

    $result = runOpeningImport($company->id,
        ['customer', 'customer_reference', 'state', 'destination', 'description', 'quantity', 'weight_kg', 'instructions'],
        [['acme industries ltd', 'JOB-1', 'in transit', 'Kumasi', 'Cement', '20', '1000', '+233 24 555 0101 before arrival']],
    );

    $shipment = Shipment::withoutGlobalScopes()->where('customer_reference', 'JOB-1')->firstOrFail();
    $event = $shipment->events()->withoutGlobalScopes()->firstOrFail();

    expect($result)->toBe(['created' => 1, 'skipped' => 0, 'errors' => []])
        ->and($shipment->state)->toBe(ShipmentState::IN_TRANSIT)
        ->and($shipment->is_opening)->toBeTrue()
        ->and($shipment->company_id)->toBe($company->id)
        ->and($shipment->customer_id)->toBe($customer->id)
        ->and((float) $shipment->total_weight_kg)->toBe(1000.0)
        // `+` starts phone numbers: never treated as a formula.
        ->and($shipment->instructions)->toStartWith('+233')
        ->and($shipment->charges()->count())->toBe(0)
        ->and($event->source)->toBe(ShipmentEventSource::SYSTEM);
});

it('reads an ERPNext shipment export through its own headings', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    Partner::factory()->create(['company_id' => $company->id, 'name' => 'Lusaka Mills']);

    FilamentHelper::actingAsCompanyUser($company, ['create_opening_logistics_shipment']);

    $result = runOpeningImport($company->id,
        ['Delivery Customer *', 'AWB Number', 'Status', 'Pickup Date', 'Value of Goods', 'Description of Content'],
        [['Lusaka Mills', 'AWB-77', 'Booked', '2026-12-20', '5000', 'Flour']],
        SpreadsheetImport::SOURCE_ERPNEXT,
    );

    $shipment = Shipment::withoutGlobalScopes()->where('customer_reference', 'AWB-77')->firstOrFail();

    expect($result['created'])->toBe(1)
        ->and($shipment->state)->toBe(ShipmentState::CONFIRMED)
        ->and((float) $shipment->declared_value)->toBe(5000.0)
        ->and($shipment->planned_pickup_at->toDateString())->toBe('2026-12-20');
});

it('refuses finished jobs, unknown customers and formula cells row by row', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    Partner::factory()->create(['company_id' => $company->id, 'name' => 'Acme']);

    FilamentHelper::actingAsCompanyUser($company, ['create_opening_logistics_shipment']);

    $result = runOpeningImport($company->id, ['customer', 'state', 'instructions'], [
        ['Acme', 'delivered', ''],
        ['Nobody Ltd', 'confirmed', ''],
        ['Acme', 'confirmed', '=HYPERLINK("http://example.test")'],
        ['Acme', 'confirmed', ''],
    ]);

    expect($result['created'])->toBe(1)
        ->and($result['skipped'])->toBe(3)
        ->and($result['errors'])->toBe([
            __('logistics::imports.errors.finished', ['row' => 2]),
            __('logistics::imports.errors.unknown-customer', ['row' => 3, 'customer' => 'Nobody Ltd']),
            __('support::spreadsheet-import.errors.formula', ['row' => 4, 'column' => 'instructions']),
        ]);
});

it('never matches another company\'s contact and never opens a job twice', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $other = LogisticsHelper::company();
    Partner::factory()->create(['company_id' => $other->id, 'name' => 'Foreign Co']);
    Partner::factory()->create(['company_id' => $company->id, 'name' => 'Acme']);

    FilamentHelper::actingAsCompanyUser($company, ['create_opening_logistics_shipment']);

    $headings = ['customer', 'customer_reference'];
    $rows = [['Foreign Co', 'X-1'], ['Acme', 'A-1']];

    $first = runOpeningImport($company->id, $headings, $rows);
    $second = runOpeningImport($company->id, $headings, $rows);

    expect($first['created'])->toBe(1)
        ->and($second['created'])->toBe(0)
        ->and($second['errors'][1])->toBe(__('logistics::imports.errors.duplicate', ['row' => 3, 'reference' => 'A-1']))
        ->and(Shipment::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);
});

it('refuses the import without the opening-shipment permission or outside the user\'s companies', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['create_logistics_shipment']);

    expect(fn () => runOpeningImport($company->id, ['customer'], [['Acme']]))->toThrow(AuthorizationException::class);

    FilamentHelper::actingAsCompanyUser($company, ['create_opening_logistics_shipment']);

    expect(fn () => runOpeningImport($other->id, ['customer'], [['Acme']]))->toThrow(AuthorizationException::class)
        ->and(Shipment::withoutGlobalScopes()->count())->toBe(0);
});

it('builds the template from the same columns the import validates', function () {
    $template = new SpreadsheetImportTemplate(OpeningShipmentImport::class);

    expect($template->headings())->toBe(array_keys(OpeningShipmentImport::columns()))
        ->and($template->array())->toHaveCount(2)
        ->and(OpeningShipmentImport::requiredColumns())->toBe(['customer']);
});
