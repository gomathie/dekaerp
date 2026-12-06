<?php

namespace Systems365\Manufacturing\Observers;

use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Manufacturing\Enums\WorkOrderProductionAvailability;
use Systems365\Manufacturing\Models\Move as ManufacturingMove;
use Systems365\PluginManager\Package;

class MoveObserver
{
    public function updated(InventoryMove $move): void
    {
        if (! Package::isPluginInstalled('manufacturing')) {
            return;
        }

        $move = ManufacturingMove::find($move->id);

        if (! $move?->raw_material_order_id) {
            return;
        }

        $rawMaterialOrder = $move->rawMaterialOrder;

        $rawMaterialOrder->computeReservationState();

        $rawMaterialOrder->saveQuietly();

        $rawMaterialOrder->workOrders->each(function ($workOrder) use ($rawMaterialOrder) {
            $workOrder->production_availability = $rawMaterialOrder->reservation_state ? WorkOrderProductionAvailability::from($rawMaterialOrder->reservation_state->value) : null;

            $workOrder->save();
        });
    }

    public function deleted(InventoryMove $move): void {}

    public function restored(InventoryMove $move): void {}
}
