<?php

namespace Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ViewQuotation as BaseViewQuotation;
use Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource;

class ViewOrderToInvoice extends BaseViewQuotation
{
    protected static string $resource = OrderToInvoiceResource::class;
}
