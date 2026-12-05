<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages\ViewPurchaseOrder;
use Systems365\Purchase\Models\LandedCost;
use Systems365\Purchase\Services\LandedCosts;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * Landed costs (I2, user 2026-12-02): freight, duty and clearing on a
 * supplier bill go into the stock cost of the shipment (purchase order) they
 * belong to, shared by received value; the part for goods already sold goes
 * to Cost of Goods Sold, and the charge's own account is credited so it is
 * counted once. A reset bill takes them back.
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

    PurchaseHelper::actingAsAdmin();

    InventoryMove::forgetAdditionalFlag();

    $this->companyId = PurchaseHelper::company()->id;
    $this->warehouse = InventoryHelper::warehouse();

    $this->valuationAccount = AccountHelper::account('income');
    $this->inputAccount = AccountHelper::account('income');
    $this->costAccount = AccountHelper::account('expense');
    $this->freightAccount = AccountHelper::account('expense');
});

afterEach(fn () => InventoryMove::forgetAdditionalFlag());

function landedPerpetual(): void
{
    app(StockValuation::class)->switchToPerpetual(
        test()->companyId,
        test()->valuationAccount->id,
        test()->inputAccount->id,
        test()->costAccount->id,
        AccountHelper::account('income')->id,
        now()->subMinute(),
    );
}

/** A shipment of two products, received: 10 × 20 = 200 and 5 × 20 = 100. */
function landedShipment(): array
{
    $first = PurchaseHelper::product();
    $second = PurchaseHelper::product();

    $order = PurchaseHelper::order(['operation_type_id' => test()->warehouse->in_type_id]);
    PurchaseHelper::line($order, $first, 10, 20);
    PurchaseHelper::line($order, $second, 5, 20);
    $order = PurchaseOrderFacade::confirmPurchaseOrder($order->refresh());
    PurchaseHelper::receiveChain($order);

    return [$order->refresh(), $first, $second];
}

/** A clearing agent's bill: one freight line, no product, booked to freight. */
function freightBill(float $amount): AccountMove
{
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);

    MoveLine::factory()->create([
        'move_id'      => $bill->id,
        'display_type' => DisplayType::PRODUCT,
        'name'         => 'Freight and clearing',
        'product_id'   => null,
        'account_id'   => test()->freightAccount->id,
        'quantity'     => 1,
        'price_unit'   => $amount,
        'currency_id'  => $bill->currency_id,
        'company_id'   => $bill->company_id,
    ]);

    return AccountHelper::post(AccountHelper::compute($bill->refresh()));
}

function landedBalance(int $accountId): float
{
    return round((float) MoveLine::withoutGlobalScopes()
        ->where('account_id', $accountId)
        ->where('parent_state', 'posted')
        ->sum(DB::raw('debit - credit')), 2);
}

function landedLayers($product)
{
    return ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->where('kind', ValuationLayer::LANDED_COST)->get();
}

it('adds a freight bill to the stock cost of its shipment, shared by value, and moves it out of the expense', function () {
    landedPerpetual();
    [$order, $first, $second] = landedShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();
    $chargeAccount = (int) $line->account_id;
    $before = landedBalance($chargeAccount);

    $landed = app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]);

    // 200 of 300 received value → 20; 100 of 300 → 10. All still in stock.
    expect($landed)->toHaveCount(1)
        ->and(landedLayers($first)->sum('value'))->toBe(20.0)
        ->and(landedLayers($second)->sum('value'))->toBe(10.0)
        ->and((float) Product::withoutGlobalScopes()->find($first->id)->cost)->toBe(22.0)
        ->and((float) Product::withoutGlobalScopes()->find($second->id)->cost)->toBe(22.0)
        ->and(landedBalance($this->valuationAccount->id))->toBe(330.0)
        ->and(landedBalance($chargeAccount))->toBe(round($before - 30, 2));
});

it('sends the share of goods already sold to cost of goods sold', function () {
    landedPerpetual();
    [$order, $first] = landedShipment();

    // Four of the first product's ten have gone to a customer.
    $sold = new ValuationLayer([
        'product_id' => $first->id, 'kind' => ValuationLayer::DELIVERY,
        'quantity'   => -4, 'unit_cost' => 20, 'value' => -80,
    ]);
    $sold->company_id = $this->companyId;
    $sold->save();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]);

    $layer = landedLayers($first)->first();

    expect($layer->value)->toBe(12.0)
        ->and($layer->cost_of_goods_value)->toBe(8.0)
        ->and(landedBalance($this->costAccount->id))->toBe(8.0);
});

it('adds a charge once, and takes it back when the bill is reset', function () {
    landedPerpetual();
    [$order, $first, $second] = landedShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]);

    // The same line again: nothing left to add.
    expect(fn () => app(LandedCosts::class)->apply($bill->refresh(), [$line->id], [$order->id]))
        ->toThrow(ValidationException::class, __(LandedCosts::LANG.'.errors.no-lines'));

    AccountHelper::resetToDraft($bill->refresh());

    expect(landedLayers($first)->sum('value'))->toBe(0.0)
        ->and(landedLayers($second)->sum('value'))->toBe(0.0)
        ->and(landedBalance($this->valuationAccount->id))->toBe(300.0)
        ->and(LandedCost::withoutGlobalScopes()->where('bill_id', $bill->id)->whereNull('reversed_at')->count())->toBe(0);
});

it('refuses a shipment of another company and a company that has not switched', function () {
    [$order] = landedShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    // Not perpetual: nothing to add to.
    expect(app(LandedCosts::class)->offered($bill))->toBeFalse()
        ->and(fn () => app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]))
        ->toThrow(ValidationException::class, __(LandedCosts::LANG.'.errors.not-available'));

    landedPerpetual();
    $foreign = PurchaseHelper::order(['company_id' => Company::factory()->create()->id]);

    expect(fn () => app(LandedCosts::class)->apply($bill->refresh(), [$line->id], [$foreign->id]))
        ->toThrow(ValidationException::class, __(LandedCosts::LANG.'.errors.no-orders'));
});

it('refuses someone who may not change the bill', function () {
    landedPerpetual();
    [$order] = landedShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    CompanyHelper::actingAsCompanyUser(PurchaseHelper::company(), ['view_any_invoice_bill', 'view_invoice_bill']);

    expect(fn () => app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]))
        ->toThrow(ValidationException::class, __(LandedCosts::LANG.'.errors.not-allowed'));
});

/** Two products of equal value but different quantity: 10 × 20 and 5 × 40. */
function landedUnevenShipment(): array
{
    $first = PurchaseHelper::product();
    $second = PurchaseHelper::product();

    $order = PurchaseHelper::order(['operation_type_id' => test()->warehouse->in_type_id]);
    PurchaseHelper::line($order, $first, 10, 20);
    PurchaseHelper::line($order, $second, 5, 40);
    $order = PurchaseOrderFacade::confirmPurchaseOrder($order->refresh());
    PurchaseHelper::receiveChain($order);

    return [$order->refresh(), $first, $second];
}

it('shares a charge by quantity when asked, and remembers it for the same charge product', function () {
    landedPerpetual();
    [$order, $first, $second] = landedUnevenShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    app(LandedCosts::class)->apply($bill, [$line->id], [$order->id], [$line->id => LandedCost::SPLIT_BY_QUANTITY]);

    // 10 of 15 units → 20; 5 of 15 → 10 (by value it would be 15 and 15).
    expect(landedLayers($first)->sum('value'))->toBe(20.0)
        ->and(landedLayers($second)->sum('value'))->toBe(10.0)
        ->and(LandedCost::withoutGlobalScopes()->where('bill_line_id', $line->id)->value('split_method'))->toBe(LandedCost::SPLIT_BY_QUANTITY);
});

it('refuses to share by weight when the products have none', function () {
    landedPerpetual();
    [$order] = landedUnevenShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();

    Product::withoutGlobalScopes()->whereIn('id', $order->lines()->pluck('product_id'))->update(['weight' => null]);

    expect(fn () => app(LandedCosts::class)->apply($bill, [$line->id], [$order->id], [$line->id => LandedCost::SPLIT_BY_WEIGHT]))
        ->toThrow(ValidationException::class, __(LandedCosts::LANG.'.errors.no-weight'));
});

it('adds duty paid as an expense to the shipment, and takes it back when the expense is deleted', function () {
    landedPerpetual();
    [$order, $first, $second] = landedShipment();

    $expense = app(ExpenseRecorder::class)->create([
        'date'               => now()->toDateString(),
        'amount'             => 60,
        'currency_id'        => PurchaseHelper::company()->currency_id,
        'expense_account_id' => $this->freightAccount->id,
        'journal_id'         => AccountHelper::bankJournal()->id,
        'reference'          => 'Customs duty',
    ], $this->companyId);

    expect(app(LandedCosts::class)->offeredForExpense($expense))->toBeTrue();

    app(LandedCosts::class)->applyExpense($expense, [$order->id]);

    expect(landedLayers($first)->sum('value'))->toBe(40.0)
        ->and(landedLayers($second)->sum('value'))->toBe(20.0)
        ->and(app(LandedCosts::class)->offeredForExpense($expense->refresh()))->toBeFalse();

    app(ExpenseRecorder::class)->delete($expense->refresh(), 'Entered twice');

    expect(landedLayers($first)->sum('value'))->toBe(0.0)
        ->and(landedLayers($second)->sum('value'))->toBe(0.0);
});

it('shows the shipment cost per unit on the order', function () {
    landedPerpetual();
    [$order] = landedShipment();

    $bill = freightBill(30);
    $line = MoveLine::withoutGlobalScopes()->where('move_id', $bill->id)->where('display_type', DisplayType::PRODUCT)->firstOrFail();
    app(LandedCosts::class)->apply($bill, [$line->id], [$order->id]);

    $summary = app(LandedCosts::class)->shipmentSummary($order);

    // 20 + 10 of freight on 10 and 5 units bought at 20: 22 a unit each.
    expect($summary['landed'])->toBe(30.0)
        ->and($summary['goods'])->toBe(300.0)
        ->and(collect($summary['products'])->pluck('landed_unit')->all())->toBe([2.0, 2.0])
        ->and(collect($summary['products'])->pluck('total_unit')->all())->toBe([22.0, 22.0])
        ->and($summary['charges'])->toHaveCount(1);

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    FilamentHelper::bootAdminPanel();

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->getKey()])
        ->assertOk()
        ->assertSee(__('purchases::filament/contributions/bill.landed-cost.summary.title'));
});
