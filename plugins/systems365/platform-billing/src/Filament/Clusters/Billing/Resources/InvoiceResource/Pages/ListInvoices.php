<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\InvoiceResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\InvoiceResource;
use Systems365\PlatformBilling\Filament\Concerns\NamesTheCompanyShown;

class ListInvoices extends ListRecords
{
    use NamesTheCompanyShown;

    protected static string $resource = InvoiceResource::class;
}
