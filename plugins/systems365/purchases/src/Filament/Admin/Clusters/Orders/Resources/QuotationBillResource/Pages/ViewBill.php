<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ViewBill as BaseViewBill;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource;

class ViewBill extends BaseViewBill
{
    protected static string $resource = QuotationBillResource::class;
}
