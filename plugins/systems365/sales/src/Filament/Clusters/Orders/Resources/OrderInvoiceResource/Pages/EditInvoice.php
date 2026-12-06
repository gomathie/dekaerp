<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages\EditInvoice as BaseEditInvoice;

class EditInvoice extends BaseEditInvoice
{
    protected static string $resource = OrderInvoiceResource::class;
}
