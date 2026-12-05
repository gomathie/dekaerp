<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ViewBill;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Models\Order;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * The purchase order and its goods on the vendor bill view (U111, user
 * 2026-12-02): any bill linked to an order shows the order and whether its
 * goods came in, and offers Goods received while they have not.
 */
beforeEach(function () {
    foreach (['accounts', 'inventories', 'purchases', 'invoices'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    // Plugins installed after the app booted have no routes in this test
    // application; the order link is a URL, so it resolves to '#' here.
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    PurchaseHelper::actingAsAdmin();

    InventoryMove::forgetAdditionalFlag();

    $this->companyId = PurchaseHelper::company()->id;
    $this->warehouse = InventoryHelper::warehouse();
});

afterEach(fn () => InventoryMove::forgetAdditionalFlag());

function linkStockOnHand($product): float
{
    return (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $product->id)
        ->whereHas('location', fn ($query) => $query->withoutGlobalScopes()->where('type', LocationType::INTERNAL))
        ->sum('quantity');
}

it('shows the purchase order a bill was made from, with its goods received', function () {
    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 3, 20);
    PurchaseHelper::receiveChain($order);

    $bill = AccountHelper::post(PurchaseHelper::createBill($order));

    FilamentHelper::bootAdminPanel();

    Livewire::test(ViewBill::class, ['record' => $bill->getKey()])
        ->assertOk()
        ->assertSee($order->refresh()->name)
        ->assertSee(__('purchases::filament/contributions/bill.goods.received'))
        // Nothing waiting: no Goods received button. Filament drops a group
        // whose actions are all hidden, so the label is what is checked.
        ->assertDontSee(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.label'));
});

it('receives the waiting goods of the order a bill made, from the bill', function () {
    $valuation = AccountHelper::account('income');
    app(StockValuation::class)->switchToPerpetual(
        $this->companyId,
        $valuation->id,
        AccountHelper::account('income')->id,
        AccountHelper::account('expense')->id,
        AccountHelper::account('income')->id,
        now()->subMinute(),
    );
    CompanySetting::query()->create(['company_id' => $this->companyId, 'goods_received_on_confirm' => false]);

    $product = PurchaseHelper::product();
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);
    MoveLine::factory()->create([
        'move_id'      => $bill->id,
        'display_type' => DisplayType::PRODUCT,
        'product_id'   => $product->id,
        'uom_id'       => $product->uom_id,
        'quantity'     => 2,
        'price_unit'   => 30,
        'currency_id'  => $bill->currency_id,
        'company_id'   => $bill->company_id,
    ]);
    $bill = AccountHelper::post(AccountHelper::compute($bill->refresh()));

    $order = Order::withoutGlobalScopes()
        ->whereIn('id', DB::table('purchases_order_account_moves')->where('move_id', $bill->id)->pluck('order_id'))
        ->firstOrFail();

    FilamentHelper::bootAdminPanel();

    $page = Livewire::test(ViewBill::class, ['record' => $bill->getKey()])
        ->assertSee($order->name)
        ->assertSee(__('purchases::filament/contributions/bill.goods.waiting'));

    expect(linkStockOnHand($product))->toBe(0.0);

    $page->callAction(TestAction::make('billGoodsReceived')->schemaComponent('purchaseOrderGoods', 'infolist'));

    expect(linkStockOnHand($product))->toBe(2.0);
});

it('shows nothing on a bill that no purchase order goes with', function () {
    // A company that has not switched: the bill makes no order.
    $product = PurchaseHelper::product();
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);
    MoveLine::factory()->create([
        'move_id'      => $bill->id,
        'display_type' => DisplayType::PRODUCT,
        'product_id'   => $product->id,
        'uom_id'       => $product->uom_id,
        'quantity'     => 1,
        'price_unit'   => 10,
        'currency_id'  => $bill->currency_id,
        'company_id'   => $bill->company_id,
    ]);
    $bill = AccountHelper::post(AccountHelper::compute($bill->refresh()));

    FilamentHelper::bootAdminPanel();

    Livewire::test(ViewBill::class, ['record' => $bill->getKey()])
        ->assertOk()
        ->assertDontSee(__('purchases::filament/contributions/bill.linked-order.label'));
});
