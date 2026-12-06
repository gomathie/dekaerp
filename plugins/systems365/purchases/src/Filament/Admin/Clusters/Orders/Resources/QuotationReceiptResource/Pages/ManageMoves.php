<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource\Pages;

use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ManageMoves as BaseManageMoves;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationReceiptResource;

class ManageMoves extends BaseManageMoves
{
    protected static string $resource = QuotationReceiptResource::class;
}
