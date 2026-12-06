<?php

namespace Systems365\Accounting\Livewire;

use Systems365\Account\Enums\MoveType;
use Systems365\Account\Livewire\InvoiceSummary as BaseInvoiceSummary;
use Systems365\Account\Models\Payment;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\PaymentResource as CustomerPaymentResource;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource as VendorPaymentResource;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class InvoiceSummary extends BaseInvoiceSummary
{
    public function getResourceUrl($record): ?string
    {
        $payment = Payment::find($record['account_payment_id']);

        return match ($record['move_type']) {
            MoveType::OUT_INVOICE => InvoiceResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_INVOICE  => BillResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::OUT_REFUND  => CreditNoteResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::IN_REFUND   => RefundResource::getUrl('view', ['record' => $record['move_id']]),
            MoveType::ENTRY       => match ($payment?->partner_type) {
                'customer', 'company' => CustomerPaymentResource::getUrl('view', ['record' => $record['account_payment_id']]),
                'supplier'            => VendorPaymentResource::getUrl('view', ['record' => $record['account_payment_id']]),
                default               => null,
            },
        };
    }
}
