<?php

use Systems365\Account\Models\Move as AccountMove;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Category;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/ManufacturingHelper.php';

/**
 * Manufacturing output cost from consumed materials (plan 13 WF-3, D-WF-3).
 *
 * A perpetual company values finished goods at the value of the components
 * the order actually used, divided by the good quantity produced. Labour,
 * power and overhead stay out. A periodic company still records nothing.
 * StockValuation remains the only writer of the layer and the journal entry.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('manufacturing');

    ManufacturingHelper::actingAsAdmin();

    Move::forgetAdditionalFlag();

    $this->companyId = ManufacturingHelper::company()->id;
    $this->warehouse = InventoryHelper::warehouse();
    $this->stock = $this->warehouse->lotStockLocation;

    $this->valuationAccount = AccountHelper::account('income');
    $this->inputAccount = AccountHelper::account('income');
    $this->costAccount = AccountHelper::account('expense');
    $this->openingAccount = AccountHelper::account('income');
});

afterEach(fn () => Move::forgetAdditionalFlag());

function outputCostReceipt($warehouse, $product, float $quantity, float $priceUnit): void
{
    $operation = InventoryHelper::receipt($warehouse, [[$product, $quantity]]);

    Move::withoutGlobalScopes()->where('operation_id', $operation->id)->update(['price_unit' => $priceUnit]);

    Inventory::confirmTransfer($operation->refresh());
    Inventory::completeTransfer($operation->refresh());
}

function outputCostSwitchToPerpetual(): void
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

it('records no output layer for a periodic company', function () {
    $finished = ManufacturingHelper::product(['cost' => 99]);
    $component = ManufacturingHelper::product(['cost' => 4]);
    $bom = ManufacturingHelper::bom($finished, [[$component, 2]]);

    InventoryHelper::stockUp($component, $this->stock, 10);

    $order = ManufacturingHelper::order($this->warehouse, $finished, $bom, 5);
    ManufacturingHelper::confirm($order);
    ManufacturingHelper::produce($order, 5);

    expect($order->refresh()->state)->toBe(ManufacturingOrderState::DONE)
        ->and(ValuationLayer::withoutGlobalScopes()->where('product_id', $finished->id)->exists())->toBeFalse();
});

it('values finished goods at consumed materials divided by good bags', function () {
    $finished = ManufacturingHelper::product(['cost' => 99]);
    $component = ManufacturingHelper::product(['cost' => 4]);
    $bom = ManufacturingHelper::bom($finished, [[$component, 2]]);

    outputCostSwitchToPerpetual();
    outputCostReceipt($this->warehouse, $component, 10, 4);

    $order = ManufacturingHelper::order($this->warehouse, $finished, $bom, 5);
    ManufacturingHelper::confirm($order);
    ManufacturingHelper::produce($order, 5);

    $output = ValuationLayer::withoutGlobalScopes()
        ->where('product_id', $finished->id)
        ->where('kind', ValuationLayer::ADJUSTMENT)
        ->sole();

    // 5 bags × 2 kg × 4 = 40; cost per bag = 8. The bag's own cost of 99
    // must not be used, or "cost per bag" would be the product card.
    expect($order->refresh()->state)->toBe(ManufacturingOrderState::DONE)
        ->and($output->quantity)->toBe(5.0)
        ->and($output->unit_cost)->toBe(8.0)
        ->and($output->value)->toBe(40.0)
        ->and((float) Product::withoutGlobalScopes()->find($finished->id)->cost)->toBe(8.0);

    $entry = AccountMove::withoutGlobalScopes()->with('lines')->find($output->account_move_id);

    expect($entry)->not->toBeNull()
        ->and((float) $entry->lines->firstWhere('account_id', $this->valuationAccount->id)->debit)->toBe(40.0)
        ->and((float) $entry->lines->firstWhere('account_id', $this->costAccount->id)->credit)->toBe(40.0);
});

it('does not include labour or a finished product cost that differs from the materials', function () {
    $finished = ManufacturingHelper::product(['cost' => 50]);
    $film = ManufacturingHelper::product(['cost' => 10]);
    $packing = ManufacturingHelper::product(['cost' => 1]);
    $bom = ManufacturingHelper::bom($finished, [[$film, 1], [$packing, 1]]);

    outputCostSwitchToPerpetual();
    outputCostReceipt($this->warehouse, $film, 4, 10);
    outputCostReceipt($this->warehouse, $packing, 4, 1);

    $order = ManufacturingHelper::order($this->warehouse, $finished, $bom, 4);
    ManufacturingHelper::confirm($order);
    ManufacturingHelper::produce($order, 4);

    $output = ValuationLayer::withoutGlobalScopes()
        ->where('product_id', $finished->id)
        ->where('kind', ValuationLayer::ADJUSTMENT)
        ->sole();

    // 4 × 10 film + 4 × 1 packing = 44; 11 per bag. Product card 50 is ignored.
    expect($output->unit_cost)->toBe(11.0)
        ->and($output->value)->toBe(44.0);
});

it('values a FIFO finished product from the same consumed materials', function () {
    $finished = ManufacturingHelper::product(['cost' => 99]);
    $component = ManufacturingHelper::product(['cost' => 4]);
    $category = Category::withoutGlobalScopes()->findOrFail($finished->category_id);
    $category->forceFill(['cost_method' => ValuationLayer::FIFO])->save();

    $bom = ManufacturingHelper::bom($finished, [[$component, 2]]);

    outputCostSwitchToPerpetual();
    outputCostReceipt($this->warehouse, $component, 10, 4);

    $order = ManufacturingHelper::order($this->warehouse, $finished, $bom, 5);
    ManufacturingHelper::confirm($order);
    ManufacturingHelper::produce($order, 5);

    $output = ValuationLayer::withoutGlobalScopes()
        ->where('product_id', $finished->id)
        ->where('kind', ValuationLayer::ADJUSTMENT)
        ->sole();

    expect($output->unit_cost)->toBe(8.0)
        ->and($output->value)->toBe(40.0)
        ->and($output->cost_method)->toBe(ValuationLayer::FIFO)
        ->and($output->remaining_quantity)->toBe(5.0)
        ->and($output->remaining_value)->toBe(40.0);
});
