<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Actions\DeleteExpenseAction;

class ViewExpense extends ViewRecord
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteExpenseAction::make(),
        ];
    }
}
