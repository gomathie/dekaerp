<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource\Pages;

use Systems365\Account\Filament\Resources\BillResource\Pages\ListBills as BaseListBills;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource;

class ListBills extends BaseListBills
{
    protected static string $resource = BillResource::class;
}
