<?php

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Services\BillPriceDifference;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * Supplier bills that differ from their receipt (I1, user decision
 * 2026-12-01, docs/completed/inventory-plan.md §6.5): the difference goes
 * into stock value for goods still on hand and to Cost of Goods Sold for
 * goods already sold, so Stock Interim (Received) clears. Recomputed per
 * order line from the records, so it never posts twice.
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

function priceDifferencePerpetual(): void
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

/** Bill the order, at another unit price than the order's. */
function billAtPrice($order, float $price): AccountMove
{
    $bill = PurchaseHelper::createBill($order);

    MoveLine::withoutGlobalScopes()
        ->where('move_id', $bill->id)
        ->where('display_type', DisplayType::PRODUCT)
        ->update(['price_unit' => $price]);

    return AccountHelper::compute($bill->refresh());
}

function postedBalance(int $accountId): float
{
    return round((float) MoveLine::withoutGlobalScopes()
        ->where('account_id', $accountId)
        ->where('parent_state', 'posted')
        ->sum(DB::raw('debit - credit')), 2);
}

function stockValueOf($product): float
{
    return round((float) ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->sum('value'), 2);
}

function priceDifferenceLayers($product)
{
    return ValuationLayer::withoutGlobalScopes()
        ->where('product_id', $product->id)
        ->where('kind', ValuationLayer::PRICE_DIFFERENCE)
        ->get();
}

it('puts a dearer bill into stock value while the goods are on hand and clears stock interim', function () {
    priceDifferencePerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 10, 20);
    PurchaseHelper::receiveChain($order);

    AccountHelper::post(billAtPrice($order, 22));

    $layers = priceDifferenceLayers($product);

    expect($layers)->toHaveCount(1)
        ->and($layers->first()->value)->toBe(20.0)
        ->and($layers->first()->cost_of_goods_value)->toBe(0.0)
        ->and(stockValueOf($product))->toBe(220.0)
        ->and((float) Product::withoutGlobalScopes()->find($product->id)->cost)->toBe(22.0)
        ->and(postedBalance($this->inputAccount->id))->toBe(0.0)
        ->and(postedBalance($this->valuationAccount->id))->toBe(220.0);
});

it('sends the part already sold to cost of goods sold', function () {
    priceDifferencePerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 10, 20);
    PurchaseHelper::receiveChain($order);

    // Four of the ten have gone to a customer since the receipt.
    $sold = new ValuationLayer([
        'product_id' => $product->id, 'kind' => ValuationLayer::DELIVERY,
        'quantity'   => -4, 'unit_cost' => 20, 'value' => -80,
    ]);
    $sold->company_id = $this->companyId;
    $sold->save();

    AccountHelper::post(billAtPrice($order, 22));

    $layer = priceDifferenceLayers($product)->first();

    expect($layer->value)->toBe(12.0)
        ->and($layer->cost_of_goods_value)->toBe(8.0)
        ->and(stockValueOf($product))->toBe(132.0)
        ->and(postedBalance($this->costAccount->id))->toBe(8.0)
        ->and(postedBalance($this->inputAccount->id))->toBe(0.0);
});

it('lowers stock value when the bill is cheaper than the receipt', function () {
    priceDifferencePerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 5, 40);
    PurchaseHelper::receiveChain($order);

    AccountHelper::post(billAtPrice($order, 36));

    expect(priceDifferenceLayers($product)->first()->value)->toBe(-20.0)
        ->and(stockValueOf($product))->toBe(180.0)
        ->and(postedBalance($this->inputAccount->id))->toBe(0.0);
});

it('corrects stock value when the goods arrive after the bill', function () {
    priceDifferencePerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 10, 20);

    // A bill matched to the order line before the goods came in.
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);
    MoveLine::factory()->create([
        'move_id'                => $bill->id,
        'display_type'           => DisplayType::PRODUCT,
        'product_id'             => $product->id,
        'uom_id'                 => $product->uom_id,
        'quantity'               => 10,
        'price_unit'             => 21,
        'currency_id'            => $bill->currency_id,
        'company_id'             => $bill->company_id,
        'purchase_order_line_id' => $order->lines()->first()->id,
    ]);
    AccountHelper::post(AccountHelper::compute($bill->refresh()));

    // Nothing received yet: nothing to correct.
    expect(priceDifferenceLayers($product))->toHaveCount(0);

    PurchaseHelper::receiveChain($order);

    expect(priceDifferenceLayers($product)->sum('value'))->toBe(10.0)
        ->and(stockValueOf($product))->toBe(210.0)
        ->and(postedBalance($this->inputAccount->id))->toBe(0.0);
});

it('takes the correction back when the bill is reset to draft, and never posts it twice', function () {
    priceDifferencePerpetual();

    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 10, 20);
    PurchaseHelper::receiveChain($order);

    $bill = AccountHelper::post(billAtPrice($order, 22));

    // A second run for the same bill finds nothing missing.
    app(BillPriceDifference::class)->syncBill($bill->refresh());
    expect(priceDifferenceLayers($product))->toHaveCount(1);

    AccountHelper::resetToDraft($bill->refresh());

    expect(priceDifferenceLayers($product)->sum('value'))->toBe(0.0)
        ->and(stockValueOf($product))->toBe(200.0)
        ->and(app(StockValuation::class)->recordedPriceDifference($this->companyId, (int) $order->lines()->first()->id))->toBe(0.0);

    AccountHelper::post($bill->refresh());

    expect(priceDifferenceLayers($product)->sum('value'))->toBe(20.0)
        ->and(postedBalance($this->inputAccount->id))->toBe(0.0);
});

it('records nothing in a company that has not switched', function () {
    $product = PurchaseHelper::product();
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $product, 10, 20);
    PurchaseHelper::receiveChain($order);

    AccountHelper::post(billAtPrice($order, 22));

    expect(priceDifferenceLayers($product))->toHaveCount(0);
});
