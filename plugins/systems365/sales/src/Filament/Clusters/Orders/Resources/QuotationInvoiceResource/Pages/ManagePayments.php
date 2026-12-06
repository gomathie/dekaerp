<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Pages\ManagePayments as BaseManagePayments;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource;

class ManagePayments extends BaseManagePayments
{
    protected static string $resource = QuotationInvoiceResource::class;
}
