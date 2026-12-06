<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class EditMaterialRequest extends EditRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = MaterialRequestResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
