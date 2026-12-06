<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages\EditBill as BaseEditBill;

class EditBill extends BaseEditBill
{
    protected static string $resource = PurchaseOrderBillResource::class;
}
