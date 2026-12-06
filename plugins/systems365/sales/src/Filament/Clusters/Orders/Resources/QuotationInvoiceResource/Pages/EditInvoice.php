<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\EditInvoice as BaseEditInvoice;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;

class EditInvoice extends BaseEditInvoice
{
    protected static string $resource = QuotationInvoiceResource::class;
}
