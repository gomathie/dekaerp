<?php

namespace Systems365\Account\Filament\Resources\BillResource\Pages;

use Filament\Actions\CreateAction;
use Systems365\Account\Filament\Resources\BillResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as BaseListBills;

class ListBills extends BaseListBills
{
    protected static string $resource = BillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
