<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderReceiptStatus;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\ConfirmAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\GoodsReceivedAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages\ViewPurchaseOrder;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation;
use Systems365\Purchase\Models\CompanySetting;
use Systems365\Purchase\Services\GoodsReceiver;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * "Goods received" on a purchase order (TRACE365, user 2026-11-30): one tick
 * validates the order's receipts so stock rises without opening Inventory.
 */
beforeEach(function () {
    foreach (['inventories', 'purchases', 'accounts'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $this->warehouse = InventoryHelper::warehouse();
    $this->stock = $this->warehouse->lotStockLocation;
});

function goodsReceivedDraft($warehouse, $product, float $qty, ?int $userId = null)
{
    $order = PurchaseHelper::order(['operation_type_id' => $warehouse->in_type_id, 'user_id' => $userId]);

    PurchaseHelper::line($order, $product, $qty, 100);

    return $order->refresh();
}

it('receives a confirmed order with one call and raises stock', function () {
    PurchaseHelper::actingAsAdmin();
    $product = PurchaseHelper::product();

    $order = PurchaseOrderFacade::confirmPurchaseOrder(goodsReceivedDraft($this->warehouse, $product, 7));

    expect(InventoryHelper::onHand($product, $this->stock))->toBe(0.0);

    $result = app(GoodsReceiver::class)->receive($order);

    expect($result)->toBe(['received' => 1, 'left_open' => []])
        ->and(InventoryHelper::onHand($product, $this->stock))->toBe(7.0)
        ->and((float) $order->refresh()->lines->first()->qty_received)->toBe(7.0)
        ->and($order->receipt_status)->toBe(OrderReceiptStatus::FULL)
        ->and(app(GoodsReceiver::class)->hasOpenReceipts($order))->toBeFalse();
});

it('refuses to receive goods on an order that is not confirmed', function () {
    PurchaseHelper::actingAsAdmin();

    $order = goodsReceivedDraft($this->warehouse, PurchaseHelper::product(), 3);

    expect(fn () => app(GoodsReceiver::class)->receive($order))
        ->toThrow(ValidationException::class, 'Confirm the order before receiving its goods.');
});

it('leaves a lot-tracked receipt open and names it instead of forcing it', function () {
    PurchaseHelper::actingAsAdmin();
    InventoryHelper::trackLots($this->warehouse->inType);
    $product = PurchaseHelper::product(['tracking' => ProductTracking::LOT]);

    $order = PurchaseOrderFacade::confirmPurchaseOrder(goodsReceivedDraft($this->warehouse, $product, 4));
    $receipt = $order->operations()->withoutGlobalScopes()->first();

    $result = app(GoodsReceiver::class)->receive($order);

    expect($result['received'])->toBe(0)
        ->and($result['left_open'])->toBe([$receipt->name])
        ->and($receipt->refresh()->state)->not->toBe(OperationState::DONE)
        ->and(InventoryHelper::onHand($product, $this->stock))->toBe(0.0);
});

it('receives the goods when Confirm is ticked "Goods received"', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'update_purchase_quotation', 'update_purchase_purchase::order']);
    $product = PurchaseHelper::product();
    $order = goodsReceivedDraft($this->warehouse, $product, 5, $user->id);

    Livewire::test(EditQuotation::class, ['record' => $order->id])
        ->callAction(ConfirmAction::class, data: ['goods_received' => true]);

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE)
        ->and(InventoryHelper::onHand($product, $this->stock))->toBe(5.0);
});

it('leaves the receipt for the warehouse when "Goods received" is unticked', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'update_purchase_quotation', 'update_purchase_purchase::order']);
    $product = PurchaseHelper::product();
    $order = goodsReceivedDraft($this->warehouse, $product, 5, $user->id);

    Livewire::test(EditQuotation::class, ['record' => $order->id])
        ->callAction(ConfirmAction::class, data: ['goods_received' => false]);

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE)
        ->and(InventoryHelper::onHand($product, $this->stock))->toBe(0.0)
        ->and(app(GoodsReceiver::class)->hasOpenReceipts($order))->toBeTrue();
});

it('offers Goods received on a confirmed order until its goods are in', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'view_purchase_purchase::order', 'update_purchase_purchase::order']);
    $product = PurchaseHelper::product();
    $order = PurchaseOrderFacade::confirmPurchaseOrder(goodsReceivedDraft($this->warehouse, $product, 2, $user->id));

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertActionVisible(GoodsReceivedAction::class)
        ->callAction(GoodsReceivedAction::class);

    expect(InventoryHelper::onHand($product, $this->stock))->toBe(2.0);

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertActionHidden(GoodsReceivedAction::class);
});

it('refuses a user who may not change the purchase order', function () {
    PurchaseHelper::actingAsAdmin();
    $order = PurchaseOrderFacade::confirmPurchaseOrder(goodsReceivedDraft($this->warehouse, PurchaseHelper::product(), 1));

    FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    expect(fn () => app(GoodsReceiver::class)->receive($order))
        ->toThrow(ValidationException::class, 'You may not change this purchase order.');
});

it('starts Goods received unticked for a company that switched it off', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'update_purchase_quotation', 'update_purchase_purchase::order']);
    $product = PurchaseHelper::product();
    $order = goodsReceivedDraft($this->warehouse, $product, 5, $user->id);

    CompanySetting::forCompany((int) $order->company_id)->fill(['goods_received_on_confirm' => false])->save();

    Livewire::test(EditQuotation::class, ['record' => $order->id])
        // No data passed: the tick box keeps its default, the company's choice.
        ->callAction(ConfirmAction::class);

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE)
        ->and(InventoryHelper::onHand($product, $this->stock))->toBe(0.0);
});

it('keeps the Goods received default per company, on unless a company turns it off', function () {
    $company = PurchaseHelper::company();
    $other = Company::factory()->create();

    expect(CompanySetting::forCompany($company->id)->goods_received_on_confirm)->toBeTrue();

    CompanySetting::forCompany($company->id)->fill(['goods_received_on_confirm' => false])->save();

    expect(CompanySetting::forCompany($company->id)->goods_received_on_confirm)->toBeFalse()
        ->and(CompanySetting::forCompany($other->id)->goods_received_on_confirm)->toBeTrue();
});
