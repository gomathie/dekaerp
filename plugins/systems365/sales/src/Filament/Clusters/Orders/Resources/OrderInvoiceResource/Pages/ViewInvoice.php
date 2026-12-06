<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages\ViewInvoice as BaseViewInvoice;

class ViewInvoice extends BaseViewInvoice
{
    protected static string $resource = OrderInvoiceResource::class;
}
