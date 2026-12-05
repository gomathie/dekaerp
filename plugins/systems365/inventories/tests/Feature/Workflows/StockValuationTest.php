<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\Product as AccountsProduct;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Settings\Pages\ManageStockValuation;
use Systems365\Inventory\Models\CompanySetting;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Perpetual stock valuation, average cost (I1, docs/completed/inventory-plan.md
 * §6; user 2026-12-01: "into stock value, TRACE365 first"). A company switched
 * to perpetual values its opening stock, every receipt at its purchase price
 * and every delivery at the running average, with one journal entry each;
 * a periodic company (the default) records nothing.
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

function valuationReceipt($warehouse, $product, float $quantity, float $priceUnit): Operation
{
    $operation = InventoryHelper::receipt($warehouse, [[$product, $quantity]]);

    Move::withoutGlobalScopes()->where('operation_id', $operation->id)->update(['price_unit' => $priceUnit]);

    Inventory::confirmTransfer($operation->refresh());
    Inventory::completeTransfer($operation->refresh());

    return $operation->refresh();
}

function valuationDelivery($warehouse, $product, float $quantity): Operation
{
    $operation = InventoryHelper::delivery($warehouse, [[$product, $quantity]]);

    Inventory::confirmTransfer($operation);
    Inventory::completeTransfer($operation->refresh());

    return $operation->refresh();
}

function switchCompanyToPerpetual(): int
{
    return app(StockValuation::class)->switchToPerpetual(
        test()->companyId,
        test()->valuationAccount->id,
        test()->inputAccount->id,
        test()->costAccount->id,
        test()->openingAccount->id,
        now()->subMinute(),
    );
}

it('records nothing for a company that has not switched', function () {
    $product = InventoryHelper::product(['cost' => 5]);

    valuationReceipt($this->warehouse, $product, 10, 8);

    expect(CompanySetting::forCompany($this->companyId)->isPerpetual())->toBeFalse()
        ->and(ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->exists())->toBeFalse();
});

it('values the opening stock at cost when a company switches', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    InventoryHelper::stockUp($product, $this->stock, 10);

    expect(switchCompanyToPerpetual())->toBeGreaterThanOrEqual(1);

    $opening = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->sole();

    expect($opening->kind)->toBe(ValuationLayer::OPENING)
        ->and($opening->quantity)->toBe(10.0)
        ->and($opening->value)->toBe(50.0)
        ->and($opening->account_move_id)->not->toBeNull()
        ->and(CompanySetting::forCompany($this->companyId)->isPerpetual())->toBeTrue();

    // Switching twice would value the same stock twice.
    expect(fn () => switchCompanyToPerpetual())->toThrow(ValidationException::class);
});

it('values a receipt at its purchase price and moves the average cost', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    InventoryHelper::stockUp($product, $this->stock, 10);
    switchCompanyToPerpetual();

    valuationReceipt($this->warehouse, $product, 10, 8);

    $receipt = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->where('kind', ValuationLayer::RECEIPT)->sole();

    expect($receipt->quantity)->toBe(10.0)
        ->and($receipt->unit_cost)->toBe(8.0)
        ->and($receipt->value)->toBe(80.0)
        // (10 × 5 + 10 × 8) ÷ 20
        ->and((float) Product::withoutGlobalScopes()->find($product->id)->cost)->toBe(6.5);

    $entry = AccountMove::withoutGlobalScopes()->with('lines')->find($receipt->account_move_id);

    expect($entry)->not->toBeNull()
        ->and((float) $entry->lines->firstWhere('account_id', $this->valuationAccount->id)->debit)->toBe(80.0)
        ->and((float) $entry->lines->firstWhere('account_id', $this->inputAccount->id)->credit)->toBe(80.0);
});

it('values a delivery at the average cost and books it to cost of goods sold', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    InventoryHelper::stockUp($product, $this->stock, 10);
    switchCompanyToPerpetual();

    valuationReceipt($this->warehouse, $product, 10, 8);
    valuationDelivery($this->warehouse, $product, 4);

    $delivery = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->where('kind', ValuationLayer::DELIVERY)->sole();

    expect($delivery->quantity)->toBe(-4.0)
        ->and($delivery->value)->toBe(-26.0)
        ->and(app(StockValuation::class)->onHand($this->companyId, $product->id))->toBe([16.0, 104.0]);

    $entry = AccountMove::withoutGlobalScopes()->with('lines')->find($delivery->account_move_id);

    expect((float) $entry->lines->firstWhere('account_id', $this->costAccount->id)->debit)->toBe(26.0)
        ->and((float) $entry->lines->firstWhere('account_id', $this->valuationAccount->id)->credit)->toBe(26.0);
});

it('values a movement once even when it is recorded again', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    switchCompanyToPerpetual();

    $operation = valuationReceipt($this->warehouse, $product, 3, 7);
    $move = Move::withoutGlobalScopes()->where('operation_id', $operation->id)->firstOrFail();

    app(StockValuation::class)->recordMove($move);

    expect(ValuationLayer::withoutGlobalScopes()->where('move_id', $move->id)->count())->toBe(1);
});

it('refuses another company\'s account when switching', function () {
    $other = Company::factory()->create();
    $this->costAccount->companies()->attach($other->id);

    expect(fn () => switchCompanyToPerpetual())->toThrow(ValidationException::class);

    expect(CompanySetting::forCompany($this->companyId)->isPerpetual())->toBeFalse();
});

it('does not let a valuation layer be changed', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    InventoryHelper::stockUp($product, $this->stock, 2);
    switchCompanyToPerpetual();

    $layer = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->sole();

    expect(fn () => $layer->update(['value' => 1]))->toThrow(LogicException::class)
        ->and(fn () => $layer->delete())->toThrow(LogicException::class);
});

/**
 * A bill for stocked goods in a perpetual company clears Stock Interim
 * (Received), which the receipt credited; booking it to an expense would
 * count the cost twice. A company that has not switched keeps its expense
 * account.
 */
it('books a bill for stocked goods to stock interim once the company is perpetual', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    $accountsProduct = fn () => AccountsProduct::withoutGlobalScopes()->findOrFail($product->id);

    expect($accountsProduct()->getAccounts($this->companyId)['expense']?->id)->not->toBe($this->inputAccount->id);

    switchCompanyToPerpetual();

    expect($accountsProduct()->getAccounts($this->companyId)['expense']?->id)->toBe($this->inputAccount->id);

    $service = InventoryHelper::product(['is_storable' => false]);

    expect(AccountsProduct::withoutGlobalScopes()->findOrFail($service->id)->getAccounts($this->companyId)['expense']?->id)
        ->not->toBe($this->inputAccount->id);
});

/**
 * The Stock valuation page (2026-12-02): only an active Super Admin opens it,
 * it switches the company the admin is working in, and once switched the
 * switch is gone, so a second click cannot book opening stock twice.
 */
it('lets only a super admin switch a company from the stock valuation page', function () {
    $product = InventoryHelper::product(['cost' => 4]);
    InventoryHelper::stockUp($product, $this->stock, 5);

    $superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::guard('web')->login($superAdmin);
    FilamentHelper::bootAdminPanel();

    expect(ManageStockValuation::canAccess())->toBeTrue();

    Livewire::test(ManageStockValuation::class)
        ->assertOk()
        ->callAction('switchToPerpetual', [
            'stock_valuation_account_id' => $this->valuationAccount->id,
            'stock_input_account_id'     => $this->inputAccount->id,
            'cost_of_goods_account_id'   => $this->costAccount->id,
            'opening_account_id'         => $this->openingAccount->id,
            'opening_date'               => now()->subMonths(5)->startOfMonth()->toDateString(),
        ])
        ->assertActionHidden('switchToPerpetual');

    // TRACE365 (user, 2026-12-02): the opening entry can sit on the date of
    // the purchase it corrects, while valuation itself starts now.
    $opening = ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->sole();

    expect(AccountMove::withoutGlobalScopes()->find($opening->account_move_id)->date->toDateString())
        ->toBe(now()->subMonths(5)->startOfMonth()->toDateString())
        ->and(CompanySetting::forCompany((int) current_company_id())->perpetual_since->isToday())->toBeTrue();

    expect(CompanySetting::forCompany((int) current_company_id())->isPerpetual())->toBeTrue()
        ->and(ValuationLayer::withoutGlobalScopes()->where('product_id', $product->id)->value('value'))->toBe(20.0);

    $clerk = User::withoutEvents(fn (): User => User::factory()->create(['is_active' => true, 'is_default' => false]));
    Auth::guard('web')->login($clerk);

    expect(ManageStockValuation::canAccess())->toBeFalse();
});
