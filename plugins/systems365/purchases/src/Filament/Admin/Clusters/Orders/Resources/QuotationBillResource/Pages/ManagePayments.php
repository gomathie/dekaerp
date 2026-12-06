<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource\Pages;

use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ManagePayments as BaseManagePayments;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationBillResource;

class ManagePayments extends BaseManagePayments
{
    protected static string $resource = QuotationBillResource::class;
}
