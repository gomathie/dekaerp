<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderBillResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages\ViewBill as BaseViewBill;

class ViewBill extends BaseViewBill
{
    protected static string $resource = PurchaseOrderBillResource::class;
}
