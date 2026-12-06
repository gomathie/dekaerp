<?php

namespace Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditExpense extends EditRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
