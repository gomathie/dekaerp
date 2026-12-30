<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Sale\Enums\InvoiceStatus;
use Systems365\Support\Models\UOM;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('sales');
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    foreach (['inventories', 'sales', 'accounts'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    SaleHelper::actingAsAdmin();

    $this->product = SaleHelper::product(['invoice_policy' => InvoicePolicy::ORDER->value]);
});

it('marks a confirmed sale order as to invoice', function () {
    $order = SaleHelper::order();
    SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);

    SaleHelper::confirm($order);

    expect($order->refresh()->invoice_status)->toBe(InvoiceStatus::TO_INVOICE);
});

it('marks the order invoiced once an invoice is created for the full ordered quantity', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);

    SaleHelper::createInvoice($order);

    expect($order->refresh()->invoice_status)->toBe(InvoiceStatus::INVOICED)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(5.0)
        ->and((float) $line->qty_to_invoice)->toBe(0.0);
});

it('returns the order to invoice when its invoice is cancelled', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);
    $invoice = SaleHelper::createInvoice($order);
    SaleHelper::postInvoice($invoice);

    SaleHelper::cancelInvoice($invoice);

    expect($invoice->refresh()->state)->toBe(MoveState::CANCEL)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(0.0)
        ->and($order->refresh()->invoice_status)->toBe(InvoiceStatus::TO_INVOICE);
});

it('re-invoices the order when a cancelled invoice is reset to draft', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);
    $invoice = SaleHelper::createInvoice($order);
    SaleHelper::postInvoice($invoice);
    SaleHelper::cancelInvoice($invoice);

    SaleHelper::resetInvoiceToDraft($invoice);

    expect((float) $line->refresh()->qty_invoiced)->toBe(5.0)
        ->and($order->refresh()->invoice_status)->toBe(InvoiceStatus::INVOICED);
});

it('nets the invoiced quantity down when the invoice is reversed into a credit note', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);
    $invoice = SaleHelper::createInvoice($order);
    SaleHelper::postInvoice($invoice);

    $creditNote = SaleHelper::reverseInvoice($invoice);
    SaleHelper::postInvoice($creditNote);

    expect($creditNote->refresh()->move_type)->toBe(MoveType::OUT_REFUND)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(0.0)
        ->and($order->refresh()->invoice_status)->toBe(InvoiceStatus::TO_INVOICE);
});

it('assigns an invoice number when creating an invoice from a sale order', function () {
    $order = SaleHelper::order();
    SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);

    $invoice = SaleHelper::createInvoice($order);

    expect($invoice->refresh()->name)->not->toBeNull()
        ->and($invoice->name)->not->toBe('');
});

/**
 * UF-047 (upstream #1888): the second invoice replaced the order line's link
 * to the first, so the order counted only the second and billed the first
 * part again.
 */
it('keeps the first invoice counted when the order line is invoiced a second time', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 5, priceUnit: 100);
    SaleHelper::confirm($order);
    SaleHelper::postInvoice(SaleHelper::createInvoice($order));

    SaleHelper::setLineQty($line->refresh(), 8);
    SaleHelper::compute($order);

    $second = SaleHelper::createInvoice($order);

    expect((float) $second->lines()->where('product_id', $this->product->id)->sum('quantity'))->toBe(3.0)
        ->and($line->refresh()->accountMoveLines()->count())->toBe(2)
        ->and((float) $line->qty_invoiced)->toBe(8.0)
        ->and((float) $line->qty_to_invoice)->toBe(0.0);
});

/**
 * UF-047 (upstream #1925): a line sold in Dozens was invoiced in the stock
 * unit's count (24 Dozens for 2), and on delivered quantities the order then
 * read "Nothing to invoice".
 */
it('invoices a line sold in another unit in that unit and marks it invoiced', function () {
    $dozens = UOM::query()->where('name', 'Dozens')->firstOrFail();

    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 2, priceUnit: 48);
    $line->update(['product_uom_id' => $dozens->id, 'product_qty' => 2, 'product_uom_qty' => 24]);
    SaleHelper::confirm($order);

    $invoice = SaleHelper::createInvoice($order);
    $invoiceLine = $invoice->lines()->where('product_id', $this->product->id)->firstOrFail();

    expect((float) $invoiceLine->quantity)->toBe(2.0)
        ->and((int) $invoiceLine->uom_id)->toBe((int) $dozens->id)
        ->and((float) $invoiceLine->price_subtotal)->toBe(96.0)
        ->and((float) $line->refresh()->qty_invoiced)->toBe(2.0)
        ->and($order->refresh()->invoice_status)->toBe(InvoiceStatus::INVOICED);
});

/**
 * UF-047 (upstream #1924): a credit note lowered before Confirm left the order
 * at "invoiced 0", because confirming the credit note recomputed no order.
 */
it('counts a partial credit note on the order once it is confirmed', function () {
    $order = SaleHelper::order();
    $line = SaleHelper::line($order, $this->product, qty: 10, priceUnit: 100);
    SaleHelper::confirm($order);
    $invoice = SaleHelper::createInvoice($order);
    SaleHelper::postInvoice($invoice);

    $creditNote = SaleHelper::reverseInvoice($invoice);
    $creditNote->lines()->where('product_id', $this->product->id)->firstOrFail()->update(['quantity' => 3]);
    SaleHelper::postInvoice($creditNote);

    expect((float) $line->refresh()->qty_invoiced)->toBe(7.0)
        ->and((float) $line->qty_to_invoice)->toBe(3.0)
        ->and($order->refresh()->invoice_status)->toBe(InvoiceStatus::TO_INVOICE);
});
