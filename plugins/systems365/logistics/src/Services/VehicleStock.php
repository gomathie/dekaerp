<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Logistics\Models\VehicleLocation;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * A truck's own internal stock location (plan 13 WF-9). The mapping lives
 * in Logistics so Fleet files are not edited. Only an internal location of
 * the vehicle's company is stored.
 */
class VehicleStock
{
    public function locationFor(Vehicle $vehicle, Warehouse $warehouse): Location
    {
        $companyId = (int) $vehicle->company_id;

        LogisticsAccess::ensureEnabled($companyId);
        PluginEntitlement::assertForCompany('inventories', $companyId);

        if ((int) $warehouse->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'warehouse' => __('logistics::loading.errors.other-company'),
            ]);
        }

        $existing = VehicleLocation::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('vehicle_id', $vehicle->id)
            ->first();

        if ($existing) {
            return Location::withoutGlobalScopes()->findOrFail($existing->location_id);
        }

        $name = 'Trucks/'.($vehicle->registration_no ?: $vehicle->id);

        $location = Location::query()->create([
            'name'         => $name,
            'type'         => LocationType::INTERNAL,
            'parent_id'    => $warehouse->lot_stock_location_id,
            'warehouse_id' => $warehouse->id,
            'company_id'   => $companyId,
            'creator_id'   => Auth::id(),
        ]);

        if ($location->type !== LocationType::INTERNAL || (int) $location->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'location' => __('logistics::loading.errors.truck-location'),
            ]);
        }

        VehicleLocation::query()->create([
            'vehicle_id'   => $vehicle->id,
            'location_id'  => $location->id,
            'warehouse_id' => $warehouse->id,
            'company_id'   => $companyId,
        ]);

        return $location;
    }

    /**
     * @param  list<array{product_id: int, quantity: float, lot_id?: int|null}>  $lines
     */
    public function loadOntoTruck(Vehicle $vehicle, Warehouse $warehouse, array $lines): Operation
    {
        $truck = $this->locationFor($vehicle, $warehouse);
        $source = Location::withoutGlobalScopes()->findOrFail($warehouse->lot_stock_location_id);

        $operation = Operation::query()->create([
            'operation_type_id'       => $warehouse->internal_type_id,
            'source_location_id'      => $source->id,
            'destination_location_id' => $truck->id,
            'state'                   => OperationState::DRAFT,
            'move_type'               => 'direct',
            'scheduled_at'            => now(),
            'company_id'              => $vehicle->company_id,
        ]);

        foreach ($lines as $line) {
            $product = Product::withoutGlobalScopes()
                ->whereKey($line['product_id'])
                ->where('company_id', $vehicle->company_id)
                ->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => __('logistics::loading.errors.other-company'),
                ]);
            }

            $move = Move::query()->create([
                'name'                    => $product->name,
                'state'                   => MoveState::DRAFT,
                'product_id'              => $product->id,
                'uom_id'                  => $product->uom_id,
                'product_uom_qty'         => $line['quantity'],
                'operation_id'            => $operation->id,
                'operation_type_id'       => $warehouse->internal_type_id,
                'source_location_id'      => $source->id,
                'destination_location_id' => $truck->id,
                'company_id'              => $vehicle->company_id,
            ]);

            if (! empty($line['lot_id'])) {
                $lot = \Systems365\Inventory\Models\Lot::withoutGlobalScopes()->find($line['lot_id']);
                app(\Systems365\Inventory\Services\LotQuality::class)->assertMayLeave($lot);

                $move->lines()->create([
                    'product_id'              => $product->id,
                    'uom_id'                  => $product->uom_id,
                    'qty'                     => $line['quantity'],
                    'lot_id'                  => $line['lot_id'],
                    'source_location_id'      => $source->id,
                    'destination_location_id' => $truck->id,
                    'operation_id'            => $operation->id,
                    'company_id'              => $vehicle->company_id,
                ]);
            }
        }

        $operation = InventoryFacade::confirmTransfer($operation);
        $operation = InventoryFacade::reserveTransfer($operation);

        return InventoryFacade::completeTransfer($operation, true);
    }
}
