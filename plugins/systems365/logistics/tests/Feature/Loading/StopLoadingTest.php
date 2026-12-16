<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\StopLine;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DeliveryQuantities;
use Systems365\Logistics\Services\StopLoading;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';

/**
 * Stop lines, loading and POD quantities (plan 13 WF-7). A held lot cannot
 * be loaded. Delivered, short, damaged and returned must add up to loaded.
 * Replaying the load key writes nothing twice.
 */
beforeEach(function (): void {
    LogisticsHelper::install();
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
});

function loadingWarehouse($company): Warehouse
{
    $warehouse = Warehouse::factory()->create([
        'company_id' => $company->id,
        'sort'       => 1,
    ]);
    $warehouse->update([
        'reception_steps' => ReceptionStep::ONE_STEP,
        'delivery_steps'  => DeliveryStep::ONE_STEP,
        'sort'            => 2,
    ]);

    return $warehouse->refresh();
}

function loadingTrip($company): Trip
{
    return Trip::query()->create([
        'company_id' => $company->id,
        'state'      => TripState::PLANNED,
    ]);
}

it('loads a delivery onto a trip and replays the same key', function (): void {
    $company = LogisticsHelper::enable(\Systems365\Support\Models\Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip', 'update_logistics_trip']);

    $warehouse = loadingWarehouse($company);
    $product = Product::factory()->create([
        'is_storable' => true,
        'company_id'  => $company->id,
    ]);
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $warehouse->lot_stock_location_id,
        'quantity'          => 50,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);

    $delivery = InventoryHelper::delivery($warehouse, [[$product, 50]]);
    $shipment = LogisticsHelper::shipment($company);
    $stop = Stop::factory()->create([
        'shipment_id' => $shipment->id,
        'type'        => StopType::DELIVERY,
        'trip_id'     => null,
    ]);
    $trip = loadingTrip($company);
    $trip->shipments()->attach($shipment->id);

    $load = app(StopLoading::class)->load($trip, [[
        'stop_id'      => $stop->id,
        'operation_id' => $delivery->id,
    ]], 'load-key-1');

    $again = app(StopLoading::class)->load($trip, [[
        'stop_id'      => $stop->id,
        'operation_id' => $delivery->id,
    ]], 'load-key-1');

    expect($again->id)->toBe($load->id)
        ->and(StopLine::withoutGlobalScopes()->where('trip_id', $trip->id)->count())->toBeGreaterThan(0)
        ->and($stop->refresh()->trip_id)->toBe($trip->id);
});

it('refuses to load a held lot', function (): void {
    $company = LogisticsHelper::enable(\Systems365\Support\Models\Company::query()->orderBy('id')->firstOrFail());
    $user = FilamentHelper::actingAsCompanyUser($company, [
        'dispatch_logistics_trip',
        'update_logistics_trip',
        'release_inventory_lot',
    ]);

    $warehouse = loadingWarehouse($company);
    $product = Product::factory()->create([
        'is_storable'      => true,
        'tracking'         => 'lot',
        'requires_release' => true,
        'company_id'       => $company->id,
    ]);
    $lot = Lot::query()->create([
        'name'       => 'HELD-1',
        'product_id' => $product->id,
        'uom_id'     => $product->uom_id,
        'company_id' => $company->id,
    ]);
    app(LotQuality::class)->hold($lot, 'qc');
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $warehouse->lot_stock_location_id,
        'lot_id'            => $lot->id,
        'quantity'          => 10,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);

    $delivery = InventoryHelper::delivery($warehouse, [[$product, 10]]);
    $delivery->refresh();
    $move = $delivery->moves()->first();
    $move?->lines()->create([
        'product_id'              => $product->id,
        'uom_id'                  => $product->uom_id,
        'qty'                     => 10,
        'lot_id'                  => $lot->id,
        'source_location_id'      => $delivery->source_location_id,
        'destination_location_id' => $delivery->destination_location_id,
        'operation_id'            => $delivery->id,
        'company_id'              => $company->id,
    ]);

    $shipment = LogisticsHelper::shipment($company);
    $stop = Stop::factory()->create(['shipment_id' => $shipment->id, 'type' => StopType::DELIVERY]);
    $trip = loadingTrip($company);
    $trip->shipments()->attach($shipment->id);

    expect(fn () => app(StopLoading::class)->load($trip, [[
        'stop_id'      => $stop->id,
        'operation_id' => $delivery->id,
    ]], 'load-held'))->toThrow(ValidationException::class);

    expect(StopLine::withoutGlobalScopes()->where('trip_id', $trip->id)->count())->toBe(0)
        ->and($lot->refresh()->quality_state)->toBe(LotQualityState::HELD)
        ->and($user)->not->toBeNull();
});

it('refuses loading without the dispatch, update or loading page permission', function (): void {
    $company = LogisticsHelper::enable(\Systems365\Support\Models\Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, []);
    $trip = loadingTrip($company);

    expect(fn () => app(StopLoading::class)->load($trip, [], 'no-perm'))
        ->toThrow(AuthorizationException::class);
});

it('refuses POD quantities that do not add up to the loaded quantity', function (): void {
    $company = LogisticsHelper::enable(\Systems365\Support\Models\Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $warehouse = loadingWarehouse($company);
    $product = Product::factory()->create([
        'is_storable' => true,
        'company_id'  => $company->id,
    ]);
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $warehouse->lot_stock_location_id,
        'quantity'          => 50,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);
    $delivery = InventoryHelper::delivery($warehouse, [[$product, 50]]);
    $shipment = LogisticsHelper::shipment($company);
    $stop = Stop::factory()->create(['shipment_id' => $shipment->id, 'type' => StopType::DELIVERY]);
    $trip = loadingTrip($company);
    $trip->shipments()->attach($shipment->id);
    app(StopLoading::class)->load($trip, [[
        'stop_id'      => $stop->id,
        'operation_id' => $delivery->id,
    ]], 'load-qty');

    $line = StopLine::withoutGlobalScopes()->where('stop_id', $stop->id)->first();

    expect(fn () => app(DeliveryQuantities::class)->apply($stop, [
        $line->id => ['delivered' => 30, 'short' => 0, 'damaged' => 0, 'returned' => 0],
    ]))->toThrow(ValidationException::class, __('logistics::loading.errors.must-add-up'));
});

it('delivers 30 of 50 and leaves a backorder', function (): void {
    $company = LogisticsHelper::enable(\Systems365\Support\Models\Company::query()->orderBy('id')->firstOrFail());
    FilamentHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $warehouse = loadingWarehouse($company);
    $product = Product::factory()->create([
        'is_storable' => true,
        'company_id'  => $company->id,
    ]);
    ProductQuantity::query()->create([
        'product_id'        => $product->id,
        'location_id'       => $warehouse->lot_stock_location_id,
        'quantity'          => 50,
        'reserved_quantity' => 0,
        'incoming_at'       => now(),
        'company_id'        => $company->id,
    ]);
    $delivery = InventoryHelper::delivery($warehouse, [[$product, 50]]);
    $shipment = LogisticsHelper::shipment($company);
    $stop = Stop::factory()->create(['shipment_id' => $shipment->id, 'type' => StopType::DELIVERY]);
    $trip = loadingTrip($company);
    $trip->shipments()->attach($shipment->id);
    app(StopLoading::class)->load($trip, [[
        'stop_id'      => $stop->id,
        'operation_id' => $delivery->id,
    ]], 'load-partial');

    $line = StopLine::withoutGlobalScopes()->where('stop_id', $stop->id)->first();
    app(DeliveryQuantities::class)->apply($stop, [
        $line->id => ['delivered' => 30, 'short' => 20, 'damaged' => 0, 'returned' => 0],
    ]);

    $delivery->refresh();
    $backorder = InventoryHelper::backorderOf($delivery->refresh());

    expect((float) $line->refresh()->delivered_qty)->toBe(30.0)
        ->and($delivery->state)->toBe(OperationState::DONE)
        ->and($backorder)->not->toBeNull();
});
