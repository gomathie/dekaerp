<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\CreateOrder;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;

class CreateQuotation extends CreateOrder
{
    protected static string $resource = QuotationResource::class;
}
