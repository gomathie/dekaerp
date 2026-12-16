<?php

use Illuminate\Auth\Access\AuthorizationException;
use Systems365\Logistics\Exceptions\LogisticsNotEnabledException;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions\PrintPackingListAction;
use Systems365\Logistics\Models\PackageType;
use Systems365\Logistics\Models\ShipmentLine;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

function parcelTemplate(array $overrides = []): PackageType
{
    return PackageType::factory()->create(array_merge([
        'length_cm'     => 120,
        'width_cm'      => 80,
        'height_cm'     => 100,
        'weight_kg'     => 25,
        'max_weight_kg' => 1000,
    ], $overrides));
}

it('fills a cargo line from its package type for the number of packages', function () {
    expect(parcelTemplate()->lineDefaults(3))->toBe([
        'length_cm' => 120.0,
        'width_cm'  => 80.0,
        'height_cm' => 100.0,
        'volume_m3' => 2.88,
        'weight_kg' => 75.0,
    ])
        // A plain package type (no template) fills nothing.
        ->and(PackageType::factory()->create()->lineDefaults(3))->toBe([]);
});

it('flags a line heavier per package than its type allows without refusing it', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);
    $pallet = parcelTemplate();

    $heavy = ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'package_type_id' => $pallet->id, 'quantity' => 2, 'weight_kg' => 2100]);
    $fine = ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'package_type_id' => $pallet->id, 'quantity' => 2, 'weight_kg' => 2000]);
    $noQuantity = ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'package_type_id' => $pallet->id, 'quantity' => 0, 'weight_kg' => 1500]);
    $noMaximum = ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'package_type_id' => parcelTemplate(['max_weight_kg' => null])->id, 'quantity' => 1, 'weight_kg' => 5000]);

    expect($heavy->exists)->toBeTrue()
        ->and($heavy->exceedsPackageMaximum())->toBeTrue()
        ->and($fine->exceedsPackageMaximum())->toBeFalse()
        ->and($noQuantity->exceedsPackageMaximum())->toBeTrue()
        ->and($noMaximum->exceedsPackageMaximum())->toBeFalse();
});

it('renders a packing list PDF beside the waybill without taking a waybill number', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    ShipmentLine::factory()->create(['shipment_id' => $shipment->id, 'package_type_id' => parcelTemplate()->id, 'description' => 'Machine parts']);

    FilamentHelper::actingAsCompanyUser($company, ['view_logistics_shipment']);

    $response = PrintPackingListAction::make()->download($shipment);

    ob_start();
    $response->sendContent();
    $content = ob_get_clean();

    expect($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($content)->toStartWith('%PDF-')
        ->and($shipment->refresh()->waybill_no)->toBeNull()
        ->and(PrintPackingListAction::fileName('SH/2026/00001'))->toBe('packing-list-SH-2026-00001.pdf');
});

it('lists sizes, marks an overweight package and hides confidential goods on the packing list', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company, ['is_confidential' => true, 'confidential_description' => 'Sealed consignment']);

    ShipmentLine::factory()->create([
        'shipment_id'     => $shipment->id,
        'package_type_id' => parcelTemplate()->id,
        'description'     => 'Gold bars',
        'quantity'        => 1,
        'weight_kg'       => 1500,
        'length_cm'       => 120,
        'width_cm'        => 80,
        'height_cm'       => 100,
    ]);

    $html = view('logistics::pdf.packing-list', [
        'record' => $shipment->refresh()->load(['company.partner', 'customer', 'deliveryAddress', 'lines.packageType']),
        'isRtl'  => false,
    ])->render();

    expect($html)->toContain('Sealed consignment')
        ->not->toContain('Gold bars')
        ->toContain('120.0 × 80.0 × 100.0 cm')
        ->toContain(__('logistics::parcels.packing-list.over-maximum-note'));
});

it('refuses the packing list without the right to view the shipment or once Logistics is off', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    FilamentHelper::actingAsCompanyUser($company);

    expect(fn () => PrintPackingListAction::make()->download($shipment))->toThrow(AuthorizationException::class);

    FilamentHelper::actingAsCompanyUser($company, ['view_logistics_shipment']);
    LogisticsHelper::disable($company);

    expect(fn () => PrintPackingListAction::make()->download($shipment))->toThrow(LogisticsNotEnabledException::class);
});
