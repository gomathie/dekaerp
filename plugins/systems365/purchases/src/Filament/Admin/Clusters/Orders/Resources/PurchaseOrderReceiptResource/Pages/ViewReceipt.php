<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderReceiptResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderReceiptResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource\Pages\ViewReceipt as BaseViewReceipt;

class ViewReceipt extends BaseViewReceipt
{
    protected static string $resource = PurchaseOrderReceiptResource::class;
}
