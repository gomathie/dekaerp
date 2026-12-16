<?php

use Illuminate\Support\Facades\DB;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Operation;
use Systems365\Logistics\Enums\CapacityCheck;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Events\ShipmentDelivered;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\ShipmentFromDelivery;
use Systems365\Logistics\Services\TripFromDeliveries;
use Systems365\Logistics\Support\InventoryLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';

/**
 * WP-17 (G4, O7): a shipment or a trip from Inventory deliveries.
 */
beforeEach(function () {
    LogisticsHelper::install();
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    LogisticsAccess::flush();

    $this->company = LogisticsHelper::enable(InventoryHelper::company());
    $this->warehouse = InventoryHelper::warehouse();
});

/**
 * An outgoing delivery to a customer, in the state given (ready by default).
 */
function inventoryDeliveryFor($test, OperationState $state = OperationState::ASSIGNED, float $quantity = 3): Operation
{
    $product = InventoryHelper::product(['weight' => 2, 'volume' => 0.5]);
    $operation = InventoryHelper::delivery($test->warehouse, [[$product, $quantity]]);
    $customer = Partner::factory()->create(['company_id' => $test->company->id, 'name' => 'Acme Stores']);

    // Set straight on the row: these tests are about Logistics reading the
    // delivery, not Inventory's reservation rules.
    Operation::withoutGlobalScopes()->whereKey($operation->id)->update([
        'state'      => $state->value,
        'partner_id' => $customer->id,
    ]);

    return $operation->refresh();
}

function deliveryLinkUser($company): void
{
    CompanyHelper::actingAsCompanyUser($company, [
        'view_any_inventory_delivery',
        'view_inventory_delivery',
        'view_any_logistics_shipment',
        'create_logistics_shipment',
        'update_logistics_shipment',
        'confirm_logistics_shipment',
        'assign_logistics_shipment',
        'create_logistics_trip',
        'update_logistics_trip',
    ]);
}

it('creates a draft shipment from a ready delivery, with its customer, lines and link', function () {
    $delivery = inventoryDeliveryFor($this);
    deliveryLinkUser($this->company);

    $shipment = app(ShipmentFromDelivery::class)->create($delivery->id);

    expect($shipment->state)->toBe(ShipmentState::DRAFT)
        ->and($shipment->company_id)->toBe($this->company->id)
        ->and($shipment->inventory_operation_id)->toBe($delivery->id)
        ->and($shipment->customer_reference)->toBe($delivery->name)
        ->and($shipment->customer?->name)->toBe('Acme Stores')
        ->and($shipment->lines()->count())->toBe(1)
        ->and((float) $shipment->lines()->first()->quantity)->toBe(3.0)
        ->and((float) $shipment->total_weight_kg)->toBe(6.0);
});

it('refuses a delivery that is not ready yet', function () {
    $delivery = inventoryDeliveryFor($this, OperationState::DRAFT);
    deliveryLinkUser($this->company);

    expect(fn () => app(ShipmentFromDelivery::class)->create($delivery->id))
        ->toThrow(DeliveryLinkRefused::class, __('logistics::inventory-link.refusals.not-ready', [
            'delivery' => $delivery->name,
            'state'    => OperationState::DRAFT->getLabel(),
        ]));

    expect(Shipment::withoutGlobalScopes()->where('inventory_operation_id', $delivery->id)->exists())->toBeFalse();
});

it('refuses to ship the same delivery twice', function () {
    $delivery = inventoryDeliveryFor($this);
    deliveryLinkUser($this->company);

    $first = app(ShipmentFromDelivery::class)->create($delivery->id);

    expect(fn () => app(ShipmentFromDelivery::class)->create($delivery->id))
        ->toThrow(DeliveryLinkRefused::class, __('logistics::inventory-link.refusals.already-shipped', [
            'shipment' => $first->name,
            'delivery' => $delivery->name,
        ]));

    expect(Shipment::withoutGlobalScopes()->where('inventory_operation_id', $delivery->id)->count())->toBe(1);
});

it('refuses a delivery of a company the user is not a member of, as not found', function () {
    $delivery = inventoryDeliveryFor($this);
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    deliveryLinkUser($other);

    expect(fn () => app(ShipmentFromDelivery::class)->create($delivery->id))
        ->toThrow(DeliveryLinkRefused::class, __('logistics::inventory-link.refusals.not-found'));

    expect(Shipment::withoutGlobalScopes()->where('inventory_operation_id', $delivery->id)->exists())->toBeFalse();
});

it('refuses deliveries of a company without the Inventory module', function () {
    $delivery = inventoryDeliveryFor($this);
    deliveryLinkUser($this->company);

    DB::table('company_plugin')
        ->where('company_id', $this->company->id)
        ->where('plugin_id', Plugin::query()->where('name', 'inventories')->value('id'))
        ->delete();
    PluginAccess::flush();

    expect(InventoryLink::availableFor($this->company->id))->toBeFalse()
        ->and(fn () => app(ShipmentFromDelivery::class)->create($delivery->id))
        ->toThrow(DeliveryLinkRefused::class, __('logistics::inventory-link.refusals.not-found'));
});

it('builds one trip from several deliveries, in loading order, with confirmed shipments', function () {
    $first = inventoryDeliveryFor($this);
    $second = inventoryDeliveryFor($this);
    deliveryLinkUser($this->company);

    ['trip' => $trip] = app(TripFromDeliveries::class)->build([$first->id, $second->id], null, [
        'loading_dock' => 'Dock 3',
    ]);

    $shipments = $trip->shipments()->orderByPivot('loading_sequence')->get();

    expect($trip->loading_dock)->toBe('Dock 3')
        ->and($shipments)->toHaveCount(2)
        ->and($shipments->pluck('inventory_operation_id')->all())->toBe([$first->id, $second->id])
        ->and($shipments->map(fn ($shipment) => (int) $shipment->pivot->loading_sequence)->all())->toBe([1, 2])
        ->and($shipments->every(fn ($shipment) => $shipment->state === ShipmentState::AWAITING_PICKUP
            || $shipment->state === ShipmentState::CONFIRMED))->toBeTrue()
        ->and($trip->stops()->count())->toBe(4);
});

it('warns when the deliveries outweigh the vehicle', function () {
    CompanySetting::forCompany($this->company->id)->forceFill(['capacity_check' => CapacityCheck::WARN])->save();

    $vehicle = Vehicle::factory()->create([
        'company_id'  => $this->company->id,
        'capacity_kg' => 5,
        'capacity_m3' => 50,
    ]);

    $delivery = inventoryDeliveryFor($this, quantity: 10);
    deliveryLinkUser($this->company);

    ['warnings' => $warnings] = app(TripFromDeliveries::class)->build([$delivery->id], null, [
        'vehicle_id' => $vehicle->id,
    ]);

    expect($warnings)->not->toBeEmpty();
});

it('refuses to build a trip from no deliveries', function () {
    deliveryLinkUser($this->company);

    expect(fn () => app(TripFromDeliveries::class)->build([]))
        ->toThrow(DeliveryLinkRefused::class, __('logistics::inventory-link.refusals.none-chosen'));
});

it('writes a note on the delivery when its shipment is delivered, and leaves its state alone', function () {
    $delivery = inventoryDeliveryFor($this);
    deliveryLinkUser($this->company);

    $shipment = app(ShipmentFromDelivery::class)->create($delivery->id);

    ShipmentDelivered::dispatch($shipment);

    $operation = Operation::withoutGlobalScopes()->findOrFail($delivery->id);

    expect($operation->messages()->where('body', 'like', '%'.$shipment->name.'%')->exists())->toBeTrue()
        ->and($operation->state)->toBe(OperationState::ASSIGNED);
});
