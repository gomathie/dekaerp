<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Inventory\Facades\Inventory;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderInvoiceStatus;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('purchases');
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    foreach (['inventories', 'purchases', 'accounts'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    PurchaseHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = PurchaseHelper::product();
});

it('dates a bill from the purchase order on the goods receipt date', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);

    $receiptDate = now()->subDays(2)->startOfDay();
    $order->operations()->where('state', 'done')->firstOrFail()->forceFill(['closed_at' => $receiptDate])->save();

    $bill = PurchaseHelper::createBill($order);

    expect($bill->invoice_date->toDateString())->toBe($receiptDate->toDateString());
});

it('marks a received purchase order as to invoice', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);

    expect($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::TO_INVOICED);
});

it('marks the order invoiced once a bill is created and posted', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);
    $line = $order->refresh()->lines->first();

    $bill = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($bill);

    expect($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::INVOICED)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(5.0);
});

it('returns the order to invoice when its bill is cancelled', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);
    $line = $order->refresh()->lines->first();
    $bill = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($bill);

    PurchaseHelper::cancelBill($bill);

    expect($bill->refresh()->state)->toBe(MoveState::CANCEL)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(0.0)
        ->and($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::TO_INVOICED);
});

it('re-bills the order when a cancelled bill is reset to draft', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);
    $line = $order->refresh()->lines->first();
    $bill = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($bill);
    PurchaseHelper::cancelBill($bill);

    PurchaseHelper::resetBillToDraft($bill);

    expect((float) $line->refresh()->qty_invoiced)->toBe(5.0)
        ->and($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::INVOICED);
});

it('nets the billed quantity down when the bill is reversed into a refund', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);
    $line = $order->refresh()->lines->first();
    $bill = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($bill);

    $refund = PurchaseHelper::reverseBill($bill);
    PurchaseHelper::postBill($refund);

    expect($refund->refresh()->move_type)->toBe(MoveType::IN_REFUND)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(0.0)
        ->and($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::TO_INVOICED);
});

it('nets the billed quantity down when a received quantity is returned and refunded', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 10);
    PurchaseHelper::receiveChain($order);
    $line = $order->refresh()->lines->first();

    $bill = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($bill);

    $receipt = $order->refresh()->operations->first();
    $receiptMove = $receipt->moves->first();
    $return = Inventory::createReturn($receipt, [$receiptMove->id => 4]);
    Inventory::completeTransfer($return->refresh());

    expect($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::TO_INVOICED);

    $refund = PurchaseHelper::createBill($order);
    PurchaseHelper::postBill($refund);

    expect($refund->refresh()->move_type)->toBe(MoveType::IN_REFUND)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(6.0)
        ->and($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::INVOICED);
});

it('assigns a bill number when creating a bill from a purchase order', function () {
    $order = PurchaseHelper::confirmedOrder($this->warehouse, $this->product, qty: 5);
    PurchaseHelper::receiveChain($order);

    $bill = PurchaseHelper::createBill($order);

    expect($bill->refresh()->name)->not->toBeNull()
        ->and($bill->name)->not->toBe('');
});

/**
 * UF-047 (upstream #1905): a bill made after goods were returned put the
 * returned quantity on it as a positive line, charging it again; the next
 * Create bill then refunded twice the return.
 */
it('credits goods returned after billing as a negative line on the next bill', function () {
    $other = PurchaseHelper::product();

    $order = PurchaseHelper::order(['operation_type_id' => $this->warehouse->in_type_id]);
    PurchaseHelper::line($order, $this->product, 10, 25);
    PurchaseHelper::line($order, $other, 10, 2);
    $order = PurchaseHelper::confirm($order)->load('operations.moves', 'lines');
    PurchaseHelper::receiveChain($order);

    $lineA = $order->refresh()->lines->firstWhere('product_id', $this->product->id);
    $lineB = $order->lines->firstWhere('product_id', $other->id);

    // The vendor bills only 4 of the first product for now.
    $bill = PurchaseHelper::createBill($order);
    $bill->lines()->where('product_id', $this->product->id)->firstOrFail()->update(['quantity' => 4]);
    PurchaseHelper::postBill($bill);

    $receipt = $order->refresh()->operations->first();
    $moveB = $receipt->moves->firstWhere('product_id', $other->id);
    $return = Inventory::createReturn($receipt, [$moveB->id => 3]);
    Inventory::completeTransfer($return->refresh());

    $next = PurchaseHelper::createBill($order);

    expect($next->refresh()->move_type)->toBe(MoveType::IN_INVOICE)
        ->and((float) $next->lines()->where('product_id', $this->product->id)->value('quantity'))->toBe(6.0)
        ->and((float) $next->lines()->where('product_id', $other->id)->value('quantity'))->toBe(-3.0);

    PurchaseHelper::postBill($next);

    expect((float) $lineA->refresh()->qty_invoiced)->toBe(10.0)
        ->and((float) $lineB->refresh()->qty_invoiced)->toBe(7.0)
        ->and($order->refresh()->invoice_status)->toBe(OrderInvoiceStatus::INVOICED);
});
