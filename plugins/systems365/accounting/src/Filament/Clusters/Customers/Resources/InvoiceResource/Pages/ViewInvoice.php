<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages;

use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice as BaseViewInvoice;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;

class ViewInvoice extends BaseViewInvoice
{
    protected static string $resource = InvoiceResource::class;

    protected static string $reverseResource = CreditNoteResource::class;
}
