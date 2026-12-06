<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationInvoiceResource\Pages\ManagePayments as BaseManagePayments;

class ManagePayments extends BaseManagePayments
{
    protected static string $resource = OrderInvoiceResource::class;
}
