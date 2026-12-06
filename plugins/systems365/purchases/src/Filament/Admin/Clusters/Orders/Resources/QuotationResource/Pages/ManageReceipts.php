<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ManageReceipts as BaseManageReceipts;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;

class ManageReceipts extends BaseManageReceipts
{
    protected static string $resource = QuotationResource::class;
}
