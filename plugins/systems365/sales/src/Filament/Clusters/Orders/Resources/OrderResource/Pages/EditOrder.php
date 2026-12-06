<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource\Pages;

use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation as BaseEditOrder;

class EditOrder extends BaseEditOrder
{
    protected static string $resource = OrderResource::class;
}
