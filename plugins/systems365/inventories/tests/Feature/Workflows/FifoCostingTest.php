<?php

use Systems365\Account\Models\Move as AccountMove;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Category;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Product\Models\Category as BaseCategory;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * FIFO costing (INV-D2; user 2026-12-02: chosen per product category, may be
 * changed while there is stock, goods sent with no batch left are booked at
 * the last cost and corrected on the next receipt). Goods out are costed from
 * the oldest batches; average cost stays the default.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    InventoryHelper::actingAsAdmin();

    Move::forgetAdditionalFlag();

    $this->companyId = InventoryHelper::company()->id;
    $this->warehouse = InventoryHelper::warehouse();
    $this->stock = $this->warehouse->lotStockLocation;

    $this->valuationAccount = AccountHelper::account('income');
    $this->inputAccount = AccountHelper::account('income');
    $this->costAccount = AccountHelper::account('expense');
    $this->openingAccount = AccountHelper::account('income');
});

afterEach(fn () => Move::forgetAdditionalFlag());

function fifoReceipt($warehouse, $product, float $quantity, float $priceUnit): Operation
{
    $operation = InventoryHelper::receipt($warehouse, [[$product, $quantity]]);

    Move::withoutGlobalScopes()->where('operation_id', $operation->id)->update(['price_unit' => $priceUnit]);

    Inventory::confirmTransfer($operation->refresh());
    Inventory::completeTransfer($operation->refresh());

    return $operation->refresh();
}

function fifoDelivery($warehouse, $product, float $quantity): Operation
{
    $operation = InventoryHelper::delivery($warehouse, [[$product, $quantity]]);

    Inventory::confirmTransfer($operation);
    Inventory::completeTransfer($operation->refresh());

    return $operation->refresh();
}

function fifoSwitchToPerpetual(): void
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

function setCostMethod(Product $product, ?string $method): Category
{
    $category = Category::withoutGlobalScopes()->findOrFail($product->category_id);
    $category->forceFill(['cost_method' => $method])->save();

    return $category;
}

function lastLayer(Product $product, string $kind): ValuationLayer
{
    return ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->where('kind', $kind)->latest('id')->firstOrFail();
}

/**
 * What the open batches hold must always equal the product's stock value:
 * the books and the batches never drift apart.
 */
function expectBatchesMatchStockValue(Product $product): void
{
    $layers = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->get();

    expect(round((float) $layers->sum('remaining_value'), 2))->toBe(round((float) $layers->sum('value'), 2));
}

it('costs goods out from the oldest batch first', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    setCostMethod($product, ValuationLayer::FIFO);
    fifoSwitchToPerpetual();

    fifoReceipt($this->warehouse, $product, 10, 5);
    fifoReceipt($this->warehouse, $product, 10, 8);
    fifoDelivery($this->warehouse, $product, 15);

    $delivery = lastLayer($product, ValuationLayer::DELIVERY);

    // 10 × 5 from the first batch, 5 × 8 from the second.
    expect($delivery->value)->toBe(-90.0)
        ->and($delivery->unit_cost)->toBe(6.0)
        ->and($delivery->cost_method)->toBe(ValuationLayer::FIFO)
        ->and(app(StockValuation::class)->onHand($this->companyId, $product->id))->toBe([5.0, 40.0])
        // What is left is from the 8 batch.
        ->and((float) Product::withoutGlobalScopes()->find($product->id)->cost)->toBe(8.0);

    $entry = AccountMove::withoutGlobalScopes()->with('lines')->find($delivery->account_move_id);

    expect((float) $entry->lines->firstWhere('account_id', $this->costAccount->id)->debit)->toBe(90.0);

    expectBatchesMatchStockValue($product);
});

it('keeps average cost when no category chooses fifo', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    fifoSwitchToPerpetual();

    fifoReceipt($this->warehouse, $product, 10, 5);
    fifoReceipt($this->warehouse, $product, 10, 8);
    fifoDelivery($this->warehouse, $product, 15);

    $delivery = lastLayer($product, ValuationLayer::DELIVERY);

    expect(app(StockValuation::class)->costMethod($product->id))->toBe(ValuationLayer::AVERAGE)
        ->and($delivery->value)->toBe(-97.5)
        ->and($delivery->remaining_quantity)->toBeNull();
});

it('takes the method from the parent category when the category has none', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    $parent = Category::withoutGlobalScopes()->findOrFail(BaseCategory::factory()->create(['company_id' => $this->companyId])->id);
    $parent->forceFill(['cost_method' => ValuationLayer::FIFO])->save();

    $category = setCostMethod($product, null);
    $category->forceFill(['parent_id' => $parent->id])->save();

    expect(app(StockValuation::class)->costMethod($product->id))->toBe(ValuationLayer::FIFO);

    // The category's own choice wins over its parent's.
    $category->forceFill(['cost_method' => ValuationLayer::AVERAGE])->save();

    expect(app(StockValuation::class)->costMethod($product->id))->toBe(ValuationLayer::AVERAGE);
});

it('starts fifo from the average cost of the stock on hand', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    fifoSwitchToPerpetual();

    fifoReceipt($this->warehouse, $product, 10, 5);
    fifoReceipt($this->warehouse, $product, 10, 8);

    // Switched while 20 are in stock at an average of 6.50.
    setCostMethod($product, ValuationLayer::FIFO);

    fifoReceipt($this->warehouse, $product, 10, 10);
    fifoDelivery($this->warehouse, $product, 25);

    $start = lastLayer($product, ValuationLayer::FIFO_START);
    $delivery = lastLayer($product, ValuationLayer::DELIVERY);

    // Nothing in the past is revalued: the start layer has no value of its own.
    expect($start->value)->toBe(0.0)
        ->and($start->unit_cost)->toBe(6.5)
        ->and($start->account_move_id)->toBeNull()
        // 20 × 6.50 from the stock on hand, then 5 × 10.
        ->and($delivery->value)->toBe(-180.0)
        ->and(app(StockValuation::class)->onHand($this->companyId, $product->id))->toBe([5.0, 50.0]);

    expectBatchesMatchStockValue($product);
});

it('books goods sent with no batch at the last cost and corrects it on the next receipt', function () {
    $product = InventoryHelper::product(['cost' => 4]);
    setCostMethod($product, ValuationLayer::FIFO);
    fifoSwitchToPerpetual();

    // On the shelf but never received in DEKA: no batch to take from.
    InventoryHelper::stockUp($product, $this->stock, 5);
    fifoDelivery($this->warehouse, $product, 5);

    $delivery = lastLayer($product, ValuationLayer::DELIVERY);

    expect($delivery->value)->toBe(-20.0)
        ->and($delivery->remaining_quantity)->toBe(-5.0);

    fifoReceipt($this->warehouse, $product, 10, 6);

    $correction = lastLayer($product, ValuationLayer::COST_CORRECTION);

    // The 5 sent really cost 6 each, not 4: 10 more cost of goods sold.
    expect($correction->value)->toBe(-10.0)
        ->and($correction->cost_of_goods_value)->toBe(10.0)
        ->and($delivery->refresh()->remaining_quantity)->toBe(0.0)
        ->and(app(StockValuation::class)->onHand($this->companyId, $product->id)[1])->toBe(30.0);

    $entry = AccountMove::withoutGlobalScopes()->with('lines')->find($correction->account_move_id);

    expect((float) $entry->lines->firstWhere('account_id', $this->costAccount->id)->debit)->toBe(10.0)
        ->and((float) $entry->lines->firstWhere('account_id', $this->valuationAccount->id)->credit)->toBe(10.0);

    expectBatchesMatchStockValue($product);
});

it('takes customer returns back at the cost they went out at', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    setCostMethod($product, ValuationLayer::FIFO);
    fifoSwitchToPerpetual();

    fifoReceipt($this->warehouse, $product, 10, 5);
    fifoReceipt($this->warehouse, $product, 10, 8);
    $delivery = fifoDelivery($this->warehouse, $product, 15);

    $sourceMove = Move::withoutGlobalScopes()->where('operation_id', $delivery->id)->firstOrFail();
    $return = Inventory::createReturn($delivery, [$sourceMove->id => 3]);
    Inventory::confirmTransfer($return->refresh());
    Inventory::completeTransfer($return->refresh());

    $returned = lastLayer($product, ValuationLayer::RETURN_IN);

    expect($returned->unit_cost)->toBe(6.0)
        ->and($returned->value)->toBe(18.0)
        ->and($returned->remaining_quantity)->toBe(3.0);

    expectBatchesMatchStockValue($product);
});

it('adds a landed cost to the batches still in stock and takes it back', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    setCostMethod($product, ValuationLayer::FIFO);
    fifoSwitchToPerpetual();

    fifoReceipt($this->warehouse, $product, 10, 5);
    $batch = lastLayer($product, ValuationLayer::RECEIPT);
    fifoDelivery($this->warehouse, $product, 4);

    $valuation = app(StockValuation::class);

    // 20 of freight on 10 units: 6 are still in this batch, 4 are sold.
    $valuation->recordLandedCost($this->companyId, 9001, [$product->id => [20, 10, [$batch->id]]], $this->inputAccount->id, now(), 'Freight');

    $landed = ValuationLayer::withoutGlobalScopes()->where('landed_cost_id', 9001)->get();

    expect(round((float) $landed->sum('value'), 2))->toBe(12.0)
        ->and(round((float) $landed->sum('cost_of_goods_value'), 2))->toBe(8.0)
        ->and($batch->refresh()->remaining_value)->toBe(42.0);

    expectBatchesMatchStockValue($product);

    // The 6 go out carrying their freight.
    fifoDelivery($this->warehouse, $product, 6);

    expect(lastLayer($product, ValuationLayer::DELIVERY)->value)->toBe(-42.0);

    // The bill is reset after everything was sold: all 20 come out of cost
    // of goods sold, nothing out of stock value.
    $valuation->reverseLandedCost($this->companyId, 9001, $this->inputAccount->id, now(), 'Freight reversed');

    $all = ValuationLayer::withoutGlobalScopes()->where('landed_cost_id', 9001)->get();

    expect(round((float) $all->sum('value'), 2))->toBe(12.0)
        ->and(round((float) $all->sum('cost_of_goods_value'), 2))->toBe(-12.0)
        ->and(round((float) $all->sum('value') + (float) $all->sum('cost_of_goods_value'), 2))->toBe(0.0);

    expectBatchesMatchStockValue($product);
});

it('saves a costing method chosen on an inventory category', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    $category = Category::withoutGlobalScopes()->findOrFail($product->category_id);

    $category->update(['cost_method' => ValuationLayer::FIFO]);

    expect($category->refresh()->cost_method)->toBe(ValuationLayer::FIFO);
});
