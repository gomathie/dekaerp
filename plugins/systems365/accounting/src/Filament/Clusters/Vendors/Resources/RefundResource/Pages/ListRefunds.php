<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource\Pages;

use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListInvoices;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class ListRefunds extends BaseListInvoices
{
    protected static string $resource = RefundResource::class;
}
