<?php

use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Filament\Clusters\Configurations\Pages\ManageCompanySettings;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Pages\ViewTrip;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\RelationManagers\StopsRelationManager;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\RoutePlanner;
use Systems365\Logistics\Services\ShipmentWorkflow;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * WP-18 screens: the routing settings and the trip's Stops tab.
 */
beforeEach(function () {
    LogisticsHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->company = LogisticsHelper::enable(LogisticsHelper::company());
});

it('refuses a private routing server address on the settings page and keeps hand planning', function () {
    FilamentHelper::actingAsCompanyUser($this->company, ['page_logistics_manage_company_settings']);

    Livewire::test(ManageCompanySettings::class)
        ->fillForm([
            'routing_provider'         => RoutingSource::OSRM->value,
            'routing_options.base_url' => 'https://192.168.1.10',
        ])
        ->call('save')
        ->assertHasErrors(['data.routing_options.base_url']);

    expect(CompanySetting::forCompany($this->company->id)->routing_provider)->toBe(RoutingSource::MANUAL);
});

it('saves a public routing server address', function () {
    FilamentHelper::actingAsCompanyUser($this->company, ['page_logistics_manage_company_settings']);

    Livewire::test(ManageCompanySettings::class)
        ->fillForm([
            'routing_provider'         => RoutingSource::OSRM->value,
            'routing_options.base_url' => 'https://93.184.216.34',
        ])
        ->call('save')
        ->assertHasNoErrors();

    $setting = CompanySetting::forCompany($this->company->id);

    expect($setting->routing_provider)->toBe(RoutingSource::OSRM)
        ->and($setting->routing_options)->toBe(['base_url' => 'https://93.184.216.34']);
});

it('lists a trip’s stops and moves one from the Stops tab', function () {
    FilamentHelper::actingAsCompanyUser($this->company, [
        'view_any_logistics_trip',
        'view_logistics_trip',
        'update_logistics_trip',
        'assign_logistics_shipment',
        'view_any_logistics_shipment',
    ]);

    $trip = Trip::create([
        'company_id' => $this->company->id,
        'state'      => TripState::PLANNED,
        'vehicle_id' => Vehicle::factory()->create(['company_id' => $this->company->id])->id,
        'driver_id'  => Driver::factory()->create(['company_id' => $this->company->id, 'license_expires_at' => now()->addYear()])->id,
    ]);

    $shipments = collect([1, 2])->map(function () {
        $shipment = LogisticsHelper::shipment($this->company);

        app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::CONFIRMED, ['source' => ShipmentEventSource::SYSTEM]);

        return $shipment->refresh();
    });

    app(DispatchService::class)->assign($trip, $shipments);

    $stops = app(RoutePlanner::class)->stops($trip)->values();

    Livewire::test(StopsRelationManager::class, ['ownerRecord' => $trip->refresh(), 'pageClass' => ViewTrip::class])
        ->assertCanSeeTableRecords($stops)
        ->callTableAction('moveUp', $stops[2])
        ->assertNotified();

    expect(app(RoutePlanner::class)->stops($trip)->pluck('id')->take(2)->all())->toBe([$stops[0]->id, $stops[2]->id]);
});
