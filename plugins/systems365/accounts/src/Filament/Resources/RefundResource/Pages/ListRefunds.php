<?php

namespace Systems365\Account\Filament\Resources\RefundResource\Pages;

use Systems365\Account\Filament\Resources\BillResource\Pages\ListBills as ListRecords;
use Systems365\Account\Filament\Resources\RefundResource;

class ListRefunds extends ListRecords
{
    protected static string $resource = RefundResource::class;
}
