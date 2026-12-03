<?php

namespace Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Webkul\Support\Filament\Concerns\HandlesCrossCompanyException;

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
