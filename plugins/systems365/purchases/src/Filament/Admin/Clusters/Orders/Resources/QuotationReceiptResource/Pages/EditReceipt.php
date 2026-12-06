<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\EditReceipt as BaseEditReceipt;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource;

class EditReceipt extends BaseEditReceipt
{
    protected static string $resource = QuotationReceiptResource::class;
}
