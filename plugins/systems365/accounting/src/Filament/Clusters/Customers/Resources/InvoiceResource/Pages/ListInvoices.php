<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages;

use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListInvoices;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;

class ListInvoices extends BaseListInvoices
{
    protected static string $resource = InvoiceResource::class;
}
