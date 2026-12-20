<?php

use Illuminate\Support\Facades\DB;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Rule;
use Systems365\Inventory\Models\Warehouse as InventoryWarehouse;
use Systems365\Manufacturing\Models\Warehouse;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/ManufacturingHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';

/**
 * 2026-12-20, found in production: 4 of 10 warehouses had no manufacturing
 * setup, because the observer looked the new warehouse up through the company
 * scope of the administrator who made it. Such a company could not
 * manufacture, and saving its warehouse failed with a database error.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('manufacturing');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
    config(['app.inventory_auto_warehouse' => true]);
});

function manufacturingWarehouseOf(string $name): Warehouse
{
    $company = Company::query()->create(['name' => $name]);

    expect(current_company_id())->not->toBe($company->id);

    return Warehouse::withoutGlobalScopes()->where('company_id', $company->id)->sole();
}

/**
 * As production held them: the setup was never made, so nothing is left over.
 */
function forgetManufacturingSetup(Warehouse $warehouse): void
{
    $types = [$warehouse->manu_type_id, $warehouse->pbm_type_id, $warehouse->sam_type_id];
    $locations = [$warehouse->pbm_loc_id, $warehouse->sam_loc_id];
    $route = $warehouse->pbm_route_id;

    $columns = collect($warehouse->getAttributes())
        ->keys()
        ->filter(fn (string $column): bool => preg_match('/^(manu_|pbm_|sam_|manufacture_.*_id$)/', $column) === 1);

    DB::table('inventories_warehouses')->where('id', $warehouse->id)->update($columns->mapWithKeys(fn (string $column) => [$column => null])->all());
    DB::table('inventories_rules')->whereIn('operation_type_id', $types)->delete();
    DB::table('inventories_route_warehouses')->where('route_id', $route)->delete();
    DB::table('inventories_routes')->where('id', $route)->delete();
    DB::table('inventories_operation_types')->whereIn('id', $types)->delete();
    DB::table('inventories_locations')->whereIn('id', $locations)->delete();
}

it('sets up manufacturing for a new company while the administrator works in another company', function () {
    $warehouse = manufacturingWarehouseOf('Maker Ltd');
    $type = OperationType::withoutGlobalScopes()->find($warehouse->manu_type_id);

    expect($type)->not->toBeNull()
        ->and($type->warehouse_id)->toBe($warehouse->id)
        ->and($type->company_id)->toBe($warehouse->company_id)
        ->and(Rule::withoutGlobalScopes()->where('company_id', $warehouse->company_id)->whereNull('warehouse_id')->count())->toBe(0);
});

it('completes a warehouse without manufacturing setup when it is saved, instead of failing', function () {
    $warehouse = manufacturingWarehouseOf('Late Maker Ltd');
    forgetManufacturingSetup($warehouse);

    InventoryWarehouse::withoutGlobalScopes()->findOrFail($warehouse->id)->update(['name' => 'Main store']);

    expect($warehouse->refresh()->name)->toBe('Main store')
        ->and($warehouse->manu_type_id)->not->toBeNull();
});

it('gives existing warehouses their missing manufacturing setup once', function () {
    $missing = manufacturingWarehouseOf('Missed Ltd');
    $sound = manufacturingWarehouseOf('Complete Ltd');
    forgetManufacturingSetup($missing);

    $migration = require __DIR__.'/../../../database/migrations/2026_12_20_000002_set_up_manufacturing_for_warehouses_without_it.php';
    $migration->up();
    $first = $missing->refresh()->manu_type_id;
    $migration->up();

    expect($first)->not->toBeNull()
        ->and($missing->refresh()->manu_type_id)->toBe($first)
        ->and(Warehouse::withoutGlobalScopes()->find($sound->id)->manu_type_id)->toBe($sound->manu_type_id);
});
