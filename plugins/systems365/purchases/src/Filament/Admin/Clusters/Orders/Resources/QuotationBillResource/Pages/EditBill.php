<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\EditBill as BaseEditBill;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource;

class EditBill extends BaseEditBill
{
    protected static string $resource = QuotationBillResource::class;
}
