<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Livewire\Livewire;
use Webkul\Inventory\Enums\MoveState;
use Webkul\Inventory\Enums\OperationState;
use Webkul\Inventory\Filament\Clusters\Reporting\Pages\SlowMovers;
use Webkul\Inventory\Filament\Clusters\Reporting\Pages\StockAgeing;
use Webkul\Inventory\Filament\Clusters\Reporting\Pages\StockByWarehouse;
use Webkul\Inventory\Filament\Clusters\Reporting\Pages\StockForecast;
use Webkul\Inventory\Models\Location;
use Webkul\Inventory\Models\Move;
use Webkul\Inventory\Models\Operation;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\Inventory\Services\StockReports;
use Webkul\PluginManager\Support\PluginAccess;
use Webkul\Security\Enums\PermissionType;
use Webkul\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Stock reports (inventory plan I4, 2026-12-01). Each report needs the
 * module and its own page permission, whose name is the one Shield
 * generates; the figures follow StockReports and stay inside the viewer's
 * company.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
});

dataset('stock reports', [
    'stock by warehouse' => [StockByWarehouse::class, 'page_inventory_stock_by_warehouse'],
    'stock ageing'       => [StockAgeing::class, 'page_inventory_stock_ageing'],
    'slow movers'        => [SlowMovers::class, 'page_inventory_slow_movers'],
    'stock forecast'     => [StockForecast::class, 'page_inventory_stock_forecast'],
]);

function actingAsStockReader(array $permissions): void
{
    $user = CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), $permissions);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();
}

function stockRows($query): array
{
    return $query->get()->keyBy('product_id')->all();
}

it('checks the permission name Shield generates', function (string $page, string $permission): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $entry): array => array_keys($entry['permissions']))
        ->all();

    expect($generated)->toContain($permission);
})->with('stock reports');

it('opens only with its permission, and renders', function (string $page, string $permission): void {
    actingAsStockReader([]);
    expect($page::canAccess())->toBeFalse();

    actingAsStockReader([$permission]);
    expect($page::canAccess())->toBeTrue();

    FilamentHelper::bootAdminPanel();
    Livewire::test($page)->call('showReport')->assertOk();
})->with('stock reports');

it('gives on hand, reserved, available and value per warehouse, internal stock of this company only', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product(['cost' => 5]);
    $stock = $warehouse->lotStockLocation;
    $customer = Location::factory()->customer()->create(['company_id' => InventoryHelper::company()->id]);
    $other = Company::factory()->create();

    $quant = InventoryHelper::stockUp($product, $stock, 10);
    $quant->forceFill(['reserved_quantity' => 3])->saveQuietly();
    InventoryHelper::stockUp($product, $customer, 99);
    ProductQuantity::withoutEvents(fn () => ProductQuantity::factory()->create([
        'product_id' => $product->id, 'location_id' => $stock->id, 'quantity' => 500, 'company_id' => $other->id,
    ]));

    actingAsStockReader(['page_inventory_stock_by_warehouse']);

    $row = stockRows(StockReports::byWarehouse()->where('inventories_product_quantities.warehouse_id', $warehouse->id))[$product->id];

    expect((float) $row->on_hand)->toBe(10.0)
        ->and((float) $row->reserved)->toBe(3.0)
        ->and((float) $row->available)->toBe(7.0)
        ->and((float) $row->stock_value)->toBe(50.0)
        ->and($row->warehouse_name)->toBe($warehouse->name);
});

it('puts stock in 30-day age buckets from its arrival date', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();
    $stock = $warehouse->lotStockLocation;

    foreach ([[5, 10], [4, 45], [1, 75], [3, 100], [2, 400]] as [$quantity, $daysAgo]) {
        InventoryHelper::stockUp($product, $stock, $quantity)
            ->forceFill(['incoming_at' => now()->subDays($daysAgo)])
            ->saveQuietly();
    }

    actingAsStockReader(['page_inventory_stock_ageing']);

    $row = stockRows(StockReports::ageing()->where('inventories_product_quantities.warehouse_id', $warehouse->id))[$product->id];

    expect((float) $row->on_hand)->toBe(15.0)
        ->and((float) $row->age_0_30)->toBe(5.0)
        ->and((float) $row->age_31_60)->toBe(4.0)
        ->and((float) $row->age_61_90)->toBe(1.0)
        ->and((float) $row->age_over_90)->toBe(5.0);
});

it('lists stock that has not gone out for the period, and not stock that went out recently', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $stock = $warehouse->lotStockLocation;
    $idle = InventoryHelper::product();
    $selling = InventoryHelper::product();

    InventoryHelper::stockUp($idle, $stock, 4);
    InventoryHelper::stockUp($selling, $stock, 6);

    $delivery = InventoryHelper::delivery($warehouse, [[$selling, 1]]);
    Move::withoutGlobalScopes()->where('operation_id', $delivery->id)->update(['state' => MoveState::DONE]);
    Operation::withoutGlobalScopes()->whereKey($delivery->id)->update(['state' => OperationState::DONE, 'closed_at' => now()->subDays(5)]);

    actingAsStockReader(['page_inventory_slow_movers']);

    $rows = stockRows(StockReports::slowMovers(90));

    expect($rows)->toHaveKey($idle->id)
        ->and($rows[$idle->id]->last_out_at)->toBeNull()
        ->and($rows)->not->toHaveKey($selling->id);

    // Five days without going out is slow over a 3-day window.
    expect(stockRows(StockReports::slowMovers(3)))->toHaveKey($selling->id);
});

it('forecasts on hand plus open receipts minus open deliveries', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();

    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 10);

    $receipt = InventoryHelper::receipt($warehouse, [[$product, 5]]);
    $delivery = InventoryHelper::delivery($warehouse, [[$product, 18]]);
    $draft = InventoryHelper::delivery($warehouse, [[$product, 100]]);

    Move::withoutGlobalScopes()->whereIn('operation_id', [$receipt->id, $delivery->id])->update(['state' => MoveState::CONFIRMED]);

    actingAsStockReader(['page_inventory_stock_forecast']);

    $row = stockRows(StockReports::forecast())[$product->id];

    // The draft delivery is not planned yet and does not count.
    expect((float) $row->on_hand)->toBe(10.0)
        ->and((float) $row->incoming)->toBe(5.0)
        ->and((float) $row->outgoing)->toBe(18.0)
        ->and((float) $row->forecast)->toBe(-3.0)
        ->and($draft->id)->toBeInt();
});
