<?php

namespace Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation as BaseEditQuotation;
use Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource;

class EditOrderToInvoice extends BaseEditQuotation
{
    protected static string $resource = OrderToInvoiceResource::class;
}
