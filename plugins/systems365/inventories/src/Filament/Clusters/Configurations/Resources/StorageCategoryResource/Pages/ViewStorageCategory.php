<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\StorageCategoryResource\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\StorageCategoryResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewStorageCategory extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = StorageCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
