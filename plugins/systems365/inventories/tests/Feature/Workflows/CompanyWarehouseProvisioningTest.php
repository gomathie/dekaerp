<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * 2026-12-04 (user, option C): a company with Inventory gets one warehouse,
 * "Head office" (HQ), so it can receive and deliver from day one. HiTrace
 * had the module and 20 stocked products but no warehouse, hence no
 * Receipts or Deliveries. The suite turns the switch off (phpunit.xml);
 * these tests turn it on.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
    config(['app.inventory_auto_warehouse' => true]);
});

function headOfficeWarehouses(int $companyId)
{
    return Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->get();
}

function companyWithoutWarehouse(string $name): Company
{
    config(['app.inventory_auto_warehouse' => false]);
    $company = Company::query()->create(['name' => $name]);
    config(['app.inventory_auto_warehouse' => true]);

    expect(headOfficeWarehouses($company->id))->toHaveCount(0);

    return $company;
}

it('gives a new company with inventory a head office warehouse with receipts and deliveries', function () {
    $company = Company::query()->create(['name' => 'Fresh Stock Ltd']);

    $warehouses = headOfficeWarehouses($company->id);
    expect($warehouses)->toHaveCount(1)
        ->and($warehouses->first()->name)->toBe(CompanyWarehouseProvisioner::NAME)
        ->and($warehouses->first()->code)->toBe(CompanyWarehouseProvisioner::CODE);

    $types = OperationType::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->pluck('type')
        ->map(fn ($type) => $type instanceof OperationTypeEnum ? $type : OperationTypeEnum::from($type));

    expect($types)->toContain(OperationTypeEnum::INCOMING)
        ->and($types)->toContain(OperationTypeEnum::OUTGOING);

    expect(app(CompanyWarehouseProvisioner::class)->provision($company))->toBeFalse()
        ->and(headOfficeWarehouses($company->id))->toHaveCount(1);
});

it('leaves a company alone once it has deleted its warehouse', function () {
    $company = Company::query()->create(['name' => 'Closed Store Ltd']);
    headOfficeWarehouses($company->id)->first()->delete();

    expect(app(CompanyWarehouseProvisioner::class)->provision($company))->toBeFalse()
        ->and(Warehouse::withoutGlobalScopes()->where('company_id', $company->id)->whereNull('deleted_at')->count())->toBe(0);
});

it('gives no warehouse to a company without inventory', function () {
    $company = companyWithoutWarehouse('Services Only Ltd');

    DB::table('company_plugin')
        ->where('company_id', $company->id)
        ->whereIn('plugin_id', DB::table('plugins')->where('name', 'inventories')->pluck('id'))
        ->delete();
    PluginAccess::flush();

    expect(app(CompanyWarehouseProvisioner::class)->provision($company))->toBeFalse()
        ->and(headOfficeWarehouses($company->id))->toHaveCount(0);
});

it('gives the warehouse when the company grants change to include inventory', function () {
    $company = companyWithoutWarehouse('Granted Later Ltd');

    Event::dispatch(PluginEntitlementService::GRANTS_CHANGED_EVENT, [$company->id]);

    expect(headOfficeWarehouses($company->id))->toHaveCount(1);
});

/**
 * 2026-12-29: the "Companies" action on the Plugins page grants one module
 * to many companies through syncForPlugin(). It must reach the same grants
 * event as the company page, or a company given Inventory there gets no
 * warehouse and no Receipts or Deliveries.
 */
it('gives the warehouse when inventory is granted from the plugins page', function () {
    $company = companyWithoutWarehouse('Granted From Plugins Ltd');
    $inventory = Systems365\PluginManager\Models\Plugin::query()->where('name', 'inventories')->firstOrFail();

    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $inventory->id)->delete();
    PluginAccess::flush();

    $others = DB::table('company_plugin')->where('plugin_id', $inventory->id)->pluck('company_id')->all();

    app(PluginEntitlementService::class)->syncForPlugin($inventory, [...$others, $company->id], auth()->user());
    PluginAccess::flush();

    expect(headOfficeWarehouses($company->id))->toHaveCount(1);
});

it('backfills companies with inventory and skips one that refuses the write', function () {
    $readOnly = companyWithoutWarehouse('Read-only Stock Ltd');
    $writable = companyWithoutWarehouse('Writable Stock Ltd');

    // Stands in for platform-billing's read-only guard, which throws the
    // same ValidationException from a saving hook.
    Warehouse::saving(function (Warehouse $warehouse) use ($readOnly): void {
        if ((int) $warehouse->company_id === $readOnly->id) {
            throw ValidationException::withMessages(['company_id' => 'read-only']);
        }
    });

    $migration = require __DIR__.'/../../../database/migrations/2026_12_04_000001_provision_head_office_warehouse_for_companies_with_inventory.php';
    $migration->up();
    $migration->up();

    expect(headOfficeWarehouses($readOnly->id))->toHaveCount(0)
        ->and(headOfficeWarehouses($writable->id))->toHaveCount(1);
});
