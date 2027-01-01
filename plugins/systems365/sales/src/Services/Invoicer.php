<?php

namespace Systems365\Sale\Services;

use Illuminate\Support\Facades\Auth;
use Systems365\Account\Enums as AccountEnums;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Sale\Enums\AdvancedPayment;
use Systems365\Sale\Models\AdvancedPaymentInvoice;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\OrderLine;
use Systems365\Sale\Settings\InvoiceSettings;
use Systems365\Sale\Support\SalesAccess;

class Invoicer
{
    public function __construct(protected InvoiceSettings $invoiceSettings) {}

    public function invoiceOrder(Order $record, array $data = []): AdvancedPaymentInvoice
    {
        // Revoking Sales for a company (SAAS-05) must stop its invoicing too, not
        // only hide the screens: a job or another plugin can call this directly,
        // and the super-admin Gate::before skips the policies that guard the UI.
        SalesAccess::assertForCompany((int) $record->company_id);

        if ($data['advance_payment_method'] == AdvancedPayment::DELIVERED->value) {
            $this->createInvoice($record);
        }

        $invoice = AdvancedPaymentInvoice::create([
            ...$data,
            'currency_id'          => $record->currency_id,
            'company_id'           => $record->company_id,
            'creator_id'           => Auth::id(),
            'deduct_down_payments' => true,
            'consolidated_billing' => true,
        ]);

        $invoice->orders()->attach($record->id);

        return $invoice;
    }

    public function createInvoice(Order $record): AccountMove
    {
        // Public and called on its own, so it repeats invoiceOrder()'s check.
        SalesAccess::assertForCompany((int) $record->company_id);

        $accountMove = new AccountMove([
            'move_type'               => AccountEnums\MoveType::OUT_INVOICE,
            'invoice_origin'          => $record->name,
            'date'                    => now(),
            'company_id'              => $record->company_id,
            'currency_id'             => $record->currency_id,
            'invoice_payment_term_id' => $record->payment_term_id,
            'partner_id'              => $record->partner_id,
            'fiscal_position_id'      => $record->fiscal_position_id,
        ]);

        // A rate confirmed on the quotation (MC-2b) carries to its invoice,
        // before the first save, so the invoice is costed at the agreed rate,
        // not the day's. forceFill: these fields are deliberately not
        // fillable, so no request can set them.
        if ($record->currency_rate_source === AccountMove::RATE_MANUAL && (float) $record->currency_rate > 0) {
            $accountMove->forceFill([
                'invoice_currency_rate'      => (float) $record->currency_rate,
                'currency_rate_source'       => AccountMove::RATE_MANUAL,
                'currency_rate_confirmed_by' => $record->currency_rate_confirmed_by,
            ]);
        }

        $accountMove->save();

        // PL-D8 / PL-6: the invoice made from the order keeps the order's list.
        // price_list_id is not fillable, so it is stamped, never taken from a request.
        if ($record->price_list_id) {
            $accountMove->forceFill(['price_list_id' => $record->price_list_id])->saveQuietly();
        }

        $record->accountMoves()->attach($accountMove->id);

        foreach ($record->lines as $line) {
            $this->createInvoiceLine($accountMove, $line);
        }

        return AccountFacade::computeAccountMove($accountMove);
    }

    public function createInvoiceLine(AccountMove $accountMove, OrderLine $orderLine): void
    {
        // UF-047 (upstream #1925, #1888): what is still to invoice, in the
        // line's own unit, under either policy. The ordered policy used
        // product_uom_qty (the stock unit: 24 Units put on a per-Dozen line
        // billed 24 Dozens) and ignored what earlier invoices had billed.
        $quantity = (float) $orderLine->qty_to_invoice;

        $accountMoveLine = $accountMove->lines()->create([
            'name'         => $orderLine->name,
            'date'         => $accountMove->date,
            'creator_id'   => $accountMove?->creator_id,
            'parent_state' => $accountMove->state,
            'quantity'     => $quantity,
            'price_unit'   => $orderLine->price_unit,
            'discount'     => $orderLine->discount,
            'currency_id'  => $accountMove->currency_id,
            'product_id'   => $orderLine->product_id,
            'uom_id'       => $orderLine->product_uom_id,
        ]);

        // UF-047 (upstream #1888): add the link, never replace it. sync()
        // dropped the first invoice's line, so the order counted only the
        // second invoice and offered to bill the first part again.
        $orderLine->accountMoveLines()->syncWithoutDetaching([$accountMoveLine->id]);

        $accountMoveLine->taxes()->sync($orderLine->taxes->pluck('id'));
    }
}
