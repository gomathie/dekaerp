<?php

use Illuminate\Auth\Access\AuthorizationException;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Logistics\Enums\CapacityCheck;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\TripNotDispatchable;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Actions\PrintManifestAction;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\ShipmentWorkflow;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * WP-22 (G9): trailers add capacity, never leave as the vehicle, and the
 * trip manifest lists what is on board.
 */
beforeEach(function () {
    LogisticsHelper::install();

    $this->company = LogisticsHelper::enable(LogisticsHelper::company());

    CompanySetting::forCompany($this->company->id)->forceFill(['capacity_check' => CapacityCheck::WARN])->save();
});

function trailerOf($company, array $overrides = []): Vehicle
{
    $type = VehicleType::factory()->create(['company_id' => $company->id, 'is_trailer' => true]);

    return Vehicle::factory()->create(array_merge([
        'company_id'      => $company->id,
        'vehicle_type_id' => $type->id,
        'capacity_kg'     => 500,
        'capacity_m3'     => 20,
    ], $overrides));
}

function crewedTrip($company, array $attributes = []): Trip
{
    return Trip::create(array_merge([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => Vehicle::factory()->create(['company_id' => $company->id, 'capacity_kg' => 100, 'capacity_m3' => 5])->id,
        'driver_id'  => Driver::factory()->create(['company_id' => $company->id, 'license_expires_at' => now()->addYear()])->id,
    ], $attributes));
}

function loadedShipment($company, array $overrides = [])
{
    $shipment = LogisticsHelper::shipment($company, $overrides);

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::CONFIRMED, [
        'source' => ShipmentEventSource::SYSTEM,
    ]);

    return $shipment->refresh();
}

function trailerUser($company): void
{
    CompanyHelper::actingAsCompanyUser($company, [
        'view_logistics_trip',
        'update_logistics_trip',
        'dispatch_logistics_trip',
        'assign_logistics_shipment',
        'view_any_logistics_shipment',
    ]);
}

it('starts every vehicle type as not a trailer', function () {
    $type = VehicleType::create(['name' => 'Box truck', 'code' => 'BOXT', 'company_id' => $this->company->id]);

    expect($type->refresh()->is_trailer)->toBeFalse();
});

it('adds the trailer’s capacity to the vehicle’s', function () {
    trailerUser($this->company);

    $withTrailer = crewedTrip($this->company, ['trailer_id' => trailerOf($this->company)->id]);
    $without = crewedTrip($this->company);

    $service = app(DispatchService::class);

    expect($service->assign($withTrailer, [loadedShipment($this->company, ['total_weight_kg' => 400, 'total_volume_m3' => 1])]))->toBe([])
        ->and($service->assign($without, [loadedShipment($this->company, ['total_weight_kg' => 400, 'total_volume_m3' => 1])]))->not->toBeEmpty();
});

it('refuses to dispatch a trailer as the vehicle', function () {
    trailerUser($this->company);

    $trailer = trailerOf($this->company);
    $trip = crewedTrip($this->company, ['vehicle_id' => $trailer->id, 'state' => TripState::ASSIGNED]);

    expect(fn () => app(DispatchService::class)->dispatch($trip))
        ->toThrow(TripNotDispatchable::class, __('logistics::trailers.refusals.vehicle-is-trailer', ['vehicle' => $trailer->registration_no]));

    expect($trip->refresh()->state)->toBe(TripState::ASSIGNED);
});

it('refuses a trailer that is not a trailer, or belongs to another company', function () {
    trailerUser($this->company);

    $other = LogisticsHelper::company();

    foreach ([
        Vehicle::factory()->create(['company_id' => $this->company->id]),
        trailerOf($other),
    ] as $notOurs) {
        $trip = crewedTrip($this->company, ['trailer_id' => $notOurs->id, 'state' => TripState::ASSIGNED]);

        expect(fn () => app(DispatchService::class)->dispatch($trip))
            ->toThrow(TripNotDispatchable::class, __('logistics::trailers.refusals.not-a-trailer'));
    }
});

it('dispatches a trip pulling a trailer of its own company', function () {
    trailerUser($this->company);

    $trip = crewedTrip($this->company, ['trailer_id' => trailerOf($this->company)->id, 'state' => TripState::ASSIGNED]);

    app(DispatchService::class)->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('prints a trip manifest with its shipments and stops', function () {
    trailerUser($this->company);

    $trip = crewedTrip($this->company, ['trailer_id' => trailerOf($this->company)->id, 'loading_dock' => 'Dock 2']);
    $shipment = loadedShipment($this->company);

    ShipmentLine::factory()->create([
        'shipment_id' => $shipment->id,
        'description' => 'Palletised cement',
    ]);

    app(DispatchService::class)->assign($trip, [$shipment]);

    $response = PrintManifestAction::make()->download($trip->refresh());

    ob_start();
    $response->sendContent();
    $content = ob_get_clean();

    expect($response->headers->get('content-type'))->toBe('application/pdf')
        ->and($content)->toStartWith('%PDF-');
});

it('builds a manifest filename without path separators', function () {
    expect(PrintManifestAction::fileName('TRP/2026/00001'))->toBe('manifest-TRP-2026-00001.pdf')
        ->and(PrintManifestAction::fileName('TRP\\2026\\00002'))->toBe('manifest-TRP-2026-00002.pdf');
});

it('refuses the manifest to someone who may not view the trip', function () {
    CompanyHelper::actingAsCompanyUser($this->company, ['view_any_logistics_shipment']);

    $trip = crewedTrip($this->company);

    expect(fn () => PrintManifestAction::make()->download($trip))
        ->toThrow(AuthorizationException::class);
});
