<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderInvoiceResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ManageInvoices as BaseManageInvoices;

class ManageInvoices extends BaseManageInvoices
{
    protected static string $resource = OrderResource::class;

    protected static ?string $relatedResource = OrderInvoiceResource::class;
}
