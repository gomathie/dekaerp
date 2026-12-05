<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderReceiptResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderReceiptResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource\Pages\EditReceipt as BaseEditReceipt;

class EditReceipt extends BaseEditReceipt
{
    protected static string $resource = PurchaseOrderReceiptResource::class;
}
