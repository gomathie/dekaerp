<?php

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderInvoiceStatus;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Settings\OrderSettings;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * A vendor bill for stocked goods entered without a purchase order, in a
 * company that values stock as it moves (I1, 2026-12-02): confirming it makes
 * a confirmed purchase order and receives the goods, so they reach stock
 * value and Stock Interim (Received) clears. Periodic companies are untouched.
 */
beforeEach(function () {
    foreach (['accounts', 'inventories', 'purchases'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    PurchaseHelper::actingAsAdmin();

    InventoryMove::forgetAdditionalFlag();

    $this->companyId = PurchaseHelper::company()->id;
    $this->warehouse = InventoryHelper::warehouse();

    $this->valuationAccount = AccountHelper::account('income');
    $this->inputAccount = AccountHelper::account('income');
    $this->costAccount = AccountHelper::account('expense');
    $this->openingAccount = AccountHelper::account('income');
});

afterEach(fn () => InventoryMove::forgetAdditionalFlag());

function billPerpetual(): void
{
    app(StockValuation::class)->switchToPerpetual(
        test()->companyId,
        test()->valuationAccount->id,
        test()->inputAccount->id,
        test()->costAccount->id,
        test()->openingAccount->id,
        now()->subMinute(),
    );
}

function stockedBill($product, float $qty, float $price, float $discount = 0): AccountMove
{
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);

    MoveLine::factory()->create([
        'move_id'      => $bill->id,
        'display_type' => DisplayType::PRODUCT,
        'product_id'   => $product->id,
        'uom_id'       => $product->uom_id,
        'quantity'     => $qty,
        'price_unit'   => $price,
        'discount'     => $discount,
        'currency_id'  => $bill->currency_id,
        'company_id'   => $bill->company_id,
    ]);

    return AccountHelper::compute($bill->refresh());
}

function stockOnHand($product): float
{
    return (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $product->id)
        ->whereHas('location', fn ($query) => $query->withoutGlobalScopes()->where('type', LocationType::INTERNAL))
        ->sum('quantity');
}

function interimBalance(): float
{
    return round((float) MoveLine::withoutGlobalScopes()
        ->where('account_id', test()->inputAccount->id)
        ->where('parent_state', 'posted')
        ->sum(DB::raw('debit - credit')), 2);
}

function ordersFromBill(AccountMove $bill)
{
    return Order::withoutGlobalScopes()
        ->whereIn('id', DB::table('purchases_order_account_moves')->where('move_id', $bill->id)->pluck('order_id'))
        ->get();
}

it('receives the goods of a bill without a purchase order and clears stock interim', function () {
    billPerpetual();

    // Order approval would park a screen-made order at "To approve"; the
    // confirmed bill is the approval.
    $settings = app(OrderSettings::class);
    $settings->enable_order_approval = true;
    $settings->order_validation_amount = 0;
    $settings->save();

    $product = PurchaseHelper::product();
    $bill = AccountHelper::post(stockedBill($product, 4, 50, 10));

    $orders = ordersFromBill($bill);

    expect($orders)->toHaveCount(1)
        ->and($orders->first()->state)->toBe(OrderState::PURCHASE)
        ->and($orders->first()->origin)->toBe($bill->name)
        ->and($orders->first()->invoice_status)->toBe(OrderInvoiceStatus::INVOICED)
        ->and(stockOnHand($product))->toBe(4.0)
        ->and((float) ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->where('kind', ValuationLayer::RECEIPT)->sum('value'))->toBe(180.0)
        ->and(interimBalance())->toBe(0.0);
});

it('makes nothing for a bill in a company that has not switched', function () {
    $product = PurchaseHelper::product();
    $bill = AccountHelper::post(stockedBill($product, 4, 50));

    expect(ordersFromBill($bill))->toHaveCount(0)
        ->and(stockOnHand($product))->toBe(0.0);
});

it('leaves a bill made from a purchase order to that order', function () {
    billPerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 3, 20);
    PurchaseHelper::receiveChain($order);

    $bill = AccountHelper::post(PurchaseHelper::createBill($order));

    expect(ordersFromBill($bill)->pluck('id')->all())->toBe([$order->id])
        ->and(stockOnHand($product))->toBe(3.0);
});

it('leaves the receipt for the warehouse when the company receives goods later', function () {
    billPerpetual();
    CompanySetting::query()->create(['company_id' => $this->companyId, 'goods_received_on_confirm' => false]);

    $product = PurchaseHelper::product();
    $bill = AccountHelper::post(stockedBill($product, 2, 30));

    $order = ordersFromBill($bill)->first();
    $receipt = $order->operations()->withoutGlobalScopes()->first();

    expect($order->state)->toBe(OrderState::PURCHASE)
        ->and($receipt->state)->not->toBe(OperationState::DONE)
        ->and(stockOnHand($product))->toBe(0.0);
});

it('cancels the order when the bill is reset before the goods arrive, and makes one again on confirm', function () {
    billPerpetual();
    CompanySetting::query()->create(['company_id' => $this->companyId, 'goods_received_on_confirm' => false]);

    $product = PurchaseHelper::product();
    $bill = AccountHelper::post(stockedBill($product, 2, 30));
    $first = ordersFromBill($bill)->first();

    AccountHelper::resetToDraft($bill);

    expect($first->refresh()->state)->toBe(OrderState::CANCELED);

    AccountHelper::post($bill->refresh());

    $live = ordersFromBill($bill)->reject(fn (Order $order): bool => $order->state === OrderState::CANCELED);

    expect($live)->toHaveCount(1)
        ->and($live->first()->id)->not->toBe($first->id);
});

it('keeps the order and its stock when the bill is reset after the goods arrived', function () {
    billPerpetual();

    $product = PurchaseHelper::product();
    $bill = AccountHelper::post(stockedBill($product, 5, 10));
    $order = ordersFromBill($bill)->first();

    AccountHelper::resetToDraft($bill);
    AccountHelper::post($bill->refresh());

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE)
        ->and(ordersFromBill($bill))->toHaveCount(1)
        ->and(stockOnHand($product))->toBe(5.0);
});
