<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages;

use Systems365\Account\Filament\Resources\BillResource\Pages\CreateBill as BaseCreateBill;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;

class CreateBill extends BaseCreateBill
{
    protected static string $resource = BillResource::class;
}
