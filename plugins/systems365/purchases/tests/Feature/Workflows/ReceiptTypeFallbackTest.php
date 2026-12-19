<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\Order;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * Confirming an order that names no receipt type ("Deliver to"). The screen
 * fills it, an order made through the API does not, and confirming one
 * answered 500 (2026-12-19).
 */
beforeEach(function (): void {
    foreach (['inventories', 'purchases', 'accounts'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $this->company = PurchaseHelper::company();

    // Only warehouses a test makes itself may answer.
    DB::table('inventories_warehouses')->update(['deleted_at' => now()]);

    // Made first, so a lookup that forgets the company finds this one.
    $this->foreignWarehouse = CompanyHelper::asNobody(
        fn () => Warehouse::factory()->create(['company_id' => Company::factory()->create()->id])->refresh()
    );
});

function orderWithoutReceiptType(): Order
{
    PurchaseHelper::actingAsAdmin();

    $order = PurchaseHelper::order(['operation_type_id' => null]);
    PurchaseHelper::line($order, PurchaseHelper::product(), 4, 25);

    return $order->refresh();
}

function receiptsOf(Order $order)
{
    return Operation::withoutGlobalScopes()
        ->whereIn('id', DB::table('purchases_order_operations')->where('purchase_order_id', $order->id)->pluck('inventory_operation_id'))
        ->get();
}

it('receives an order with no receipt type into its own company\'s warehouse, never another company\'s', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $order = orderWithoutReceiptType();

    expect($order->operation_type_id)->toBeNull()
        ->and($this->foreignWarehouse->in_type_id)->not->toBeNull()
        ->and($this->foreignWarehouse->in_type_id)->toBeLessThan($warehouse->in_type_id);

    $order = PurchaseHelper::confirm($order);
    $receipts = receiptsOf($order);

    expect($order->state)->toBe(OrderState::PURCHASE)
        ->and($order->operation_type_id)->toBe($warehouse->in_type_id)
        ->and($receipts)->toHaveCount(1)
        ->and($receipts->first()->operation_type_id)->toBe($warehouse->in_type_id)
        ->and($receipts->first()->company_id)->toBe($this->company->id);
});

it('confirms an order without a receipt when its company has no warehouse', function (): void {
    $order = PurchaseHelper::confirm(orderWithoutReceiptType());

    expect($order->state)->toBe(OrderState::PURCHASE)
        ->and($order->operation_type_id)->toBeNull()
        ->and(receiptsOf($order))->toBeEmpty();
});
