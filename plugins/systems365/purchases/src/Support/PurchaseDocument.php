<?php

namespace Systems365\Purchase\Support;

use Illuminate\Support\Carbon;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Enums\RequisitionState;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\Requisition;
use Systems365\Support\Support\PrintedDocument;

/**
 * What a printed request for quotation, purchase order or purchase agreement
 * shows, for the shared `support::pdfs.document` layout (user, 2026-12-03:
 * "company logos on documents, like Zoho"). The old upstream templates had
 * no logo and no brand colour; invoices and quotations moved to the shared
 * layout in plan #9 R-8.
 *
 * Tax per document (TRACE365, user 2026-11-30) is kept: the Taxes column,
 * the untaxed amount and the tax row print only when a line carries a tax.
 */
class PurchaseDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function order(Order $order, bool $requestForQuotation = false): array
    {
        $order->loadMissing(['company.partner.country', 'company.partner.state', 'partner.country', 'partner.state', 'currency', 'paymentTerm', 'user', 'lines.product', 'lines.uom', 'lines.taxes']);

        $currency = $order->currency?->name;
        $money = fn (float|int|string|null $amount): string => money((float) $amount, $currency);
        $hasTax = $order->lines->contains(fn ($line): bool => $line->taxes->isNotEmpty());

        $lines = $order->lines->map(function ($line) use ($money, $hasTax): array {
            $product = $line->product?->name;
            $label = trim((string) $line->name);

            return [
                'name'        => $product ?: ($label !== '' ? $label : '—'),
                'description' => $product && $label !== '' && $label !== $product ? $label : null,
                'quantity'    => PrintedDocument::quantity($line->product_qty),
                'unit'        => $line->uom?->name,
                'rate'        => $money($line->price_unit),
                'discount'    => (float) $line->discount > 0 ? PrintedDocument::quantity($line->discount).'%' : '',
                'taxes'       => $hasTax ? $line->taxes->pluck('name')->implode(', ') : '',
                'amount'      => $money($line->price_subtotal),
            ];
        })->values()->all();

        $totals = [];

        if ($hasTax) {
            $totals[] = ['label' => __('support::documents.subtotal'), 'value' => $money($order->untaxed_amount)];
            $totals[] = ['label' => __('support::documents.tax'), 'value' => $money($order->tax_amount)];
        }

        $totals[] = ['label' => __('support::documents.total'), 'value' => $money($order->total_amount), 'class' => 'total'];

        return [
            'title'         => __('support::documents.titles.'.($requestForQuotation ? 'request-for-quotation' : 'purchase-order')),
            'number'        => $order->name,
            'status'        => $order->state === OrderState::CANCELED ? __('support::documents.statuses.cancelled') : null,
            'accent'        => PrintedDocument::accent($order->company),
            'company'       => PrintedDocument::company($order->company),
            'party_label'   => __('support::documents.vendor'),
            'party'         => PrintedDocument::party($order->partner),
            'headline'      => ['label' => __('support::documents.total'), 'value' => $money($order->total_amount)],
            'meta'          => array_values(array_filter([
                [__('purchases::app.documents.order-deadline'), $order->ordered_at?->translatedFormat('d M Y')],
                [__('purchases::app.documents.expected-arrival'), $order->planned_at?->translatedFormat('d M Y')],
                [__('purchases::app.documents.order-reference'), $order->partner_reference],
                [__('purchases::app.documents.buyer'), $order->user?->name],
                [__('support::documents.payment-terms'), $requestForQuotation ? null : $order->paymentTerm?->name],
            ], fn (array $row): bool => filled($row[1]))),
            'show_discount' => collect($lines)->contains(fn (array $line): bool => $line['discount'] !== ''),
            'show_taxes'    => $hasTax,
            'lines'         => $lines,
            'totals'        => $totals,
            'sections'      => [],
            'payment'       => [],
            'notes'         => $order->description,
            'terms'         => null,
        ];
    }

    /**
     * A purchase agreement (blanket order or purchase template) lists agreed
     * prices; it has no tax or total of its own, so each line's amount is
     * quantity × agreed price and no totals print.
     *
     * @return array<string, mixed>
     */
    public static function agreement(Requisition $agreement): array
    {
        $agreement->loadMissing(['company.partner.country', 'company.partner.state', 'company.currency', 'partner.country', 'partner.state', 'currency', 'user', 'lines.uom', 'lines.product.uom']);

        $currency = $agreement->currency?->name ?? $agreement->company?->currency?->name;
        $money = fn (float|int|string|null $amount): string => money((float) $amount, $currency);

        $lines = $agreement->lines->map(fn ($line): array => [
            'name'        => $line->product?->name ?? '—',
            'description' => null,
            'quantity'    => PrintedDocument::quantity($line->qty),
            'unit'        => $line->uom?->name ?? $line->product?->uom?->name,
            'rate'        => $money($line->price_unit),
            'discount'    => '',
            'taxes'       => '',
            'amount'      => $money((float) $line->qty * (float) $line->price_unit),
        ])->values()->all();

        // starts_at / ends_at are not cast on Requisition: plain date strings.
        $validity = collect([$agreement->starts_at, $agreement->ends_at])
            ->filter()
            ->map(fn ($date): string => Carbon::parse($date)->translatedFormat('d M Y'))
            ->implode(' – ');

        return [
            'title'         => __('support::documents.titles.purchase-agreement'),
            'number'        => $agreement->name,
            'status'        => $agreement->state === RequisitionState::CANCELED ? __('support::documents.statuses.cancelled') : null,
            'accent'        => PrintedDocument::accent($agreement->company),
            'company'       => PrintedDocument::company($agreement->company),
            'party_label'   => __('support::documents.vendor'),
            'party'         => PrintedDocument::party($agreement->partner),
            'headline'      => null,
            'meta'          => array_values(array_filter([
                [__('purchases::app.documents.agreement-validity'), $validity],
                [__('purchases::app.documents.reference'), $agreement->reference],
                [__('purchases::app.documents.buyer'), $agreement->user?->name],
            ], fn (array $row): bool => filled($row[1]))),
            'show_discount' => false,
            'show_taxes'    => false,
            'lines'         => $lines,
            'totals'        => [],
            'sections'      => [],
            'payment'       => [],
            'notes'         => $agreement->description,
            'terms'         => null,
        ];
    }
}
