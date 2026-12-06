<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Pages\ListShipments;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Pages\ManageTimeline;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Pages\ViewShipment;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Logistics\Support\LogisticsAccess;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();

    // The panel boots before the plugin is installed in tests, so its routes are
    // missing when this file runs on its own. Same approach as the Accounts tests.
    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');
});

it('lists shipments for a permitted user of an enabled company', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment']);

    Livewire::test(ListShipments::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$shipment])
        ->assertCanRenderTableColumn('name')
        ->assertCanRenderTableColumn('state');
});

it('forbids the shipment list without permission', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    FilamentHelper::actingAsCompanyUser($company, []);

    Livewire::test(ListShipments::class)->assertForbidden();
});

it('never shows another company’s shipments', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());

    $mine = LogisticsHelper::shipment($a);
    $theirs = LogisticsHelper::shipment($b);

    FilamentHelper::actingAsCompanyUser($a, ['view_any_logistics_shipment']);

    Livewire::test(ListShipments::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);

    expect(Shipment::query()->whereKey($theirs->id)->exists())->toBeFalse();
});

it('loads the list relations once, not once per row', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    foreach (range(1, 5) as $ignored) {
        LogisticsHelper::shipment($company);
    }

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment']);

    $statements = [];

    DB::listen(function ($query) use (&$statements): void {
        $statements[] = $query->sql;
    });

    Livewire::test(ListShipments::class)->assertOk();

    $hits = fn (string $table): int => collect($statements)
        ->filter(fn (string $sql): bool => str_contains($sql, '"'.$table.'"'))
        ->count();

    // Each table behind a column is queried a fixed number of times for the whole
    // page. Per-row loading would give five or more.
    // (HasCustomFields loads per record, which is framework behaviour, so the
    // total query count is not asserted here.)
    expect($hits('partners_partners'))->toBeLessThanOrEqual(2)
        ->and($hits('logistics_service_types'))->toBeLessThanOrEqual(2)
        ->and($hits('companies'))->toBeLessThanOrEqual(3);
});

it('shows the shipment and its timeline', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::CONFIRMED);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment']);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])->assertOk();

    Livewire::test(ManageTimeline::class, ['record' => $shipment->id])
        ->assertOk()
        ->assertCanSeeTableRecords($shipment->events()->get());
});

it('offers the waybill action on the shipment view page', function () {
    // WP-6 built PrintWaybillAction but could not register it: ViewShipment is
    // a WP-2 file. This asserts the wiring, which its own tests cannot reach.
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment']);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])
        ->assertActionVisible('printWaybill');
});

it('streams the waybill so livewire can deliver it as a download', function () {
    // A dompdf download() response is an Illuminate\Http\Response holding the
    // PDF bytes. Livewire only intercepts StreamedResponse and
    // BinaryFileResponse, so that response was JSON-encoded into the update
    // payload and failed with "Malformed UTF-8 characters".
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment']);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])
        ->callAction('printWaybill')
        ->assertFileDownloaded(contentType: 'application/pdf');

    expect($shipment->refresh()->waybill_no)->not->toBeNull();
});

it('forbids the shipment view page, and so the waybill action, without the view permission', function () {
    // Not assertActionHidden: without `view` the page itself is forbidden, so
    // the component never mounts and there is no action to inspect. Being
    // unreachable is the stronger guarantee, so that is what is asserted.
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment']);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])->assertForbidden();
});

it('confirms a shipment from the view page and refuses without the permission', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company, ['view_logistics_shipment', 'view_any_logistics_shipment']);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])
        ->assertActionHidden('confirmShipment');

    $user = FilamentHelper::actingAsCompanyUser($company, ['view_logistics_shipment', 'view_any_logistics_shipment', 'confirm_logistics_shipment']);

    // The four preconditions the Confirm action depends on, compared as one
    // array so a failure names which one broke rather than just reporting that
    // the action was hidden.
    expect([
        'permission' => $user->can('confirm_logistics_shipment'),
        'enabled'    => LogisticsAccess::enabledFor($shipment->company_id),
        'policy'     => $user->can('confirm', $shipment),
        'state'      => $shipment->refresh()->state->value,
    ])->toBe([
        'permission' => true,
        'enabled'    => true,
        'policy'     => true,
        'state'      => ShipmentState::DRAFT->value,
    ]);

    Livewire::test(ViewShipment::class, ['record' => $shipment->id])
        ->assertActionVisible('confirmShipment')
        ->callAction('confirmShipment');

    expect($shipment->refresh()->state)->toBe(ShipmentState::CONFIRMED);
});

it('finds shipments in global search only within the user’s companies', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());

    $mine = LogisticsHelper::shipment($a, ['customer_reference' => 'FINDME-A']);
    LogisticsHelper::shipment($b, ['customer_reference' => 'FINDME-B']);

    // "view" is needed as well: Filament drops a search result whose record the
    // user may not open, because it has no URL to link to.
    FilamentHelper::actingAsCompanyUser($a, ['view_any_logistics_shipment', 'view_logistics_shipment']);

    // The scoped query must see exactly the caller's shipment...
    $scoped = ShipmentResource::getGlobalSearchEloquentQuery()
        ->where('customer_reference', 'like', '%FINDME%')
        ->pluck('customer_reference');

    expect($scoped)->toHaveCount(1)
        ->and($scoped->first())->toBe('FINDME-A');

    // ...and the resource's own search must return it and nothing else.
    $results = collect(ShipmentResource::getGlobalSearchResults('FINDME'))->pluck('title');

    expect($results)->toHaveCount(1)
        ->and($results->first())->toBe($mine->name);
});
