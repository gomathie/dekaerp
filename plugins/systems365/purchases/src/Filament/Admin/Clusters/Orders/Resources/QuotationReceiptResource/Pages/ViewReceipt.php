<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ViewReceipt as BaseViewReceipt;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource;

class ViewReceipt extends BaseViewReceipt
{
    protected static string $resource = QuotationReceiptResource::class;
}
