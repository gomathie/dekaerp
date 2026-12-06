<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages\ManagePayments as BaseManagePayments;

class ManagePayments extends BaseManagePayments
{
    protected static string $resource = PurchaseOrderBillResource::class;
}
