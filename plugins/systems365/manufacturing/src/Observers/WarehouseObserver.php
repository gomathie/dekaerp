<?php

namespace Systems365\Manufacturing\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Systems365\Inventory\Models\Warehouse as InventoryWarehouse;
use Systems365\Manufacturing\Models\Warehouse as ManufacturingWarehouse;
use Systems365\PluginManager\Package;

class WarehouseObserver implements ShouldHandleEventsAfterCommit
{
    public function created(InventoryWarehouse $warehouse): void
    {
        $warehouse = static::resolveManufacturingWarehouse($warehouse);

        if (! $warehouse) {
            return;
        }

        $warehouse->setUpManufacturing();
    }

    public function updated(InventoryWarehouse $warehouse): void
    {
        $warehouse = static::resolveManufacturingWarehouse($warehouse);

        if (! $warehouse) {
            return;
        }

        // A warehouse without its manufacturing types has nothing to sync: the
        // update ran with an empty id and the save failed (2026-12-20).
        if ($warehouse->manu_type_id === null) {
            $warehouse->setUpManufacturing();

            return;
        }

        $warehouse->syncManufacturingWarehouseConfiguration();
    }

    protected static function resolveManufacturingWarehouse(InventoryWarehouse $warehouse): ?ManufacturingWarehouse
    {
        if (! Package::isPluginInstalled('manufacturing')) {
            return null;
        }

        // Past the scopes: a Super Admin adds a company while working in
        // another one, and the scoped read found nothing, so the new
        // warehouse silently got no manufacturing setup (2026-12-20).
        return ManufacturingWarehouse::withoutGlobalScopes()->whereNull('deleted_at')->find($warehouse->id);
    }

    public function deleted(InventoryWarehouse $warehouse): void {}

    public function restored(InventoryWarehouse $warehouse): void {}
}
