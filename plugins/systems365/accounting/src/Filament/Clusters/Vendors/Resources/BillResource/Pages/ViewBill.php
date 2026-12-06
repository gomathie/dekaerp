<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource\Pages;

use Systems365\Account\Filament\Resources\BillResource\Pages\ViewBill as BaseViewBill;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\RefundResource;

class ViewBill extends BaseViewBill
{
    protected static string $resource = BillResource::class;

    protected static string $reverseResource = RefundResource::class;
}
