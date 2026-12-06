<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ManageBills as BaseManageBills;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;

class ManageBills extends BaseManageBills
{
    protected static string $resource = PurchaseOrderResource::class;

    protected static ?string $relatedResource = PurchaseOrderBillResource::class;
}
