<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ViewInvoice as BaseViewInvoice;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;

class ViewInvoice extends BaseViewInvoice
{
    protected static string $resource = QuotationInvoiceResource::class;
}
