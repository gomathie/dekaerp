<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource\Pages;

use Systems365\Account\Filament\Resources\InvoiceResource\Pages\CreateInvoice as BaseCreateInvoice;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;

class CreateInvoice extends BaseCreateInvoice
{
    protected static string $resource = InvoiceResource::class;
}
