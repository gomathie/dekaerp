<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Rule;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Company;
use Systems365\Support\Models\Sequence;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * 2026-12-20, found in production: a Super Admin creates a company while
 * working in another one. The new company's Head office warehouse was made,
 * but every step after it read through the company scope and silently missed
 * the new rows: transfer types, locations and rules had no warehouse, "Stock"
 * was not under "HQ", and the numbers lost the warehouse code. Four companies
 * created since 2026-12-09 were like that.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
    config(['app.inventory_auto_warehouse' => true]);
});

function warehouseMadeFromAnotherCompany(string $name): Warehouse
{
    $company = Company::query()->create(['name' => $name]);

    expect(current_company_id())->not->toBe($company->id);

    return Warehouse::withoutGlobalScopes()->where('company_id', $company->id)->sole();
}

/**
 * The warehouse's own Manufacturing records. In a full run of this suite
 * another test has installed Manufacturing, which adds its types, rules and
 * locations to every warehouse; this file is about Inventory's. Manufacturing
 * tests its own in WarehouseSetupTest.
 *
 * @param  array<int, string>  $columns
 * @return array<int, int>
 */
function manufacturingRecordIds(Warehouse $warehouse, array $columns): array
{
    if (! Schema::hasColumns('inventories_warehouses', $columns)) {
        return [];
    }

    return array_values(array_filter((array) DB::table('inventories_warehouses')->where('id', $warehouse->id)->first($columns)));
}

/**
 * @return array<string, mixed>
 */
function warehouseLinks(Warehouse $warehouse): array
{
    $of = fn (string $model, array $manufacturing, string $by = 'id') => $model::withoutGlobalScopes()
        ->where('company_id', $warehouse->company_id)
        ->whereNotIn($by, manufacturingRecordIds($warehouse, $manufacturing));
    $stock = Location::withoutGlobalScopes()->findOrFail($warehouse->lot_stock_location_id);

    return [
        'types without warehouse'     => $of(OperationType::class, ['manu_type_id', 'pbm_type_id', 'sam_type_id'])->whereNull('warehouse_id')->count(),
        'rules without warehouse'     => $of(Rule::class, ['pbm_route_id'], 'route_id')->whereNull('warehouse_id')->count(),
        'locations in the warehouse'  => $of(Location::class, ['pbm_loc_id', 'sam_loc_id'])->where('warehouse_id', $warehouse->id)->count(),
        'stock name'                  => $stock->full_name,
        'stock path'                  => $stock->parent_path,
        'receipt number starts with'  => substr((string) Sequence::withoutGlobalScopes()
            ->where('scope_type', (new OperationType)->getMorphClass())
            ->where('scope_id', $warehouse->in_type_id)
            ->value('prefix'), 0, 6),
    ];
}

/**
 * @return array<string, mixed>
 */
function soundWarehouseLinks(Warehouse $warehouse): array
{
    return [
        'types without warehouse'     => 0,
        'rules without warehouse'     => 0,
        'locations in the warehouse'  => 6,
        'stock name'                  => 'HQ/Stock',
        'stock path'                  => $warehouse->view_location_id.'/'.$warehouse->lot_stock_location_id.'/',
        'receipt number starts with'  => 'HQ-IN-',
    ];
}

it('links a new company\'s warehouse completely while the administrator works in another company', function () {
    $warehouse = warehouseMadeFromAnotherCompany('Linked Ltd');

    expect($warehouse->name)->toBe(CompanyWarehouseProvisioner::NAME)
        ->and(warehouseLinks($warehouse))->toBe(soundWarehouseLinks($warehouse));
});

it('repairs a warehouse made before the fix, twice without harm, and leaves a sound one alone', function () {
    $broken = warehouseMadeFromAnotherCompany('Broken Ltd');
    $sound = warehouseMadeFromAnotherCompany('Sound Ltd');

    // What production held: nothing linked, a flat location tree, no code.
    foreach (['inventories_operation_types', 'inventories_rules', 'inventories_locations'] as $table) {
        DB::table($table)->where('company_id', $broken->company_id)->update(['warehouse_id' => null]);
    }
    DB::table('inventories_locations')
        ->where('parent_id', $broken->view_location_id)
        ->update(['parent_path' => DB::raw("id || '/'"), 'full_name' => DB::raw('name')]);
    DB::table('sequences')
        ->where('scope_type', (new OperationType)->getMorphClass())
        ->where('scope_id', $broken->in_type_id)
        ->update(['prefix' => 'IN-%(y)']);

    // A shelf someone added under Stock since then.
    $shelf = Location::withoutGlobalScopes()->findOrFail($broken->lot_stock_location_id)->replicate();
    $shelf->forceFill(['name' => 'Shelf A', 'barcode' => null, 'is_replenish' => false, 'parent_id' => $broken->lot_stock_location_id, 'warehouse_id' => null])->saveQuietly();

    $soundBefore = warehouseLinks($sound);

    $migration = require __DIR__.'/../../../database/migrations/2026_12_20_000001_link_warehouses_made_from_another_company.php';
    $migration->up();
    $migration->up();

    $shelf = Location::withoutGlobalScopes()->findOrFail($shelf->id);

    expect(warehouseLinks($broken))->toBe([
        ...soundWarehouseLinks($broken),
        'locations in the warehouse' => 7,
    ])
        ->and($shelf->full_name)->toBe('HQ/Stock/Shelf A')
        ->and($shelf->warehouse_id)->toBe($broken->id)
        ->and(warehouseLinks($sound))->toBe($soundBefore);
});
