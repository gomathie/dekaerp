<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Systems365\Invoice\Filament\Clusters\Vendors\Actions\RecordCostAction;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    public function getSubheading(): ?string
    {
        return __(ExpenseResource::LANG.'.navigation.hint');
    }

    protected function getHeaderActions(): array
    {
        return [
            RecordCostAction::make(),
            CreateAction::make()
                ->label(__(ExpenseResource::LANG.'.actions.new'))
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
