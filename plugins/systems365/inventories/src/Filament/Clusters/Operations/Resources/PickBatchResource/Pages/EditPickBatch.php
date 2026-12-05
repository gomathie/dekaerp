<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class EditPickBatch extends EditRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = PickBatchResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
