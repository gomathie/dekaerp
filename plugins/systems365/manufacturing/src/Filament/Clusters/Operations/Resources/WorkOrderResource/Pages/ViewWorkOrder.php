<?php

namespace Systems365\Manufacturing\Filament\Clusters\Operations\Resources\WorkOrderResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\WorkOrderResource;
use Systems365\Support\Filament\Concerns\HasRepeatableEntryColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewWorkOrder extends ViewRecord
{
    use HasRecordNavigationTabs, HasRepeatableEntryColumnManager;

    protected static string $resource = WorkOrderResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->display_name;
    }
}
