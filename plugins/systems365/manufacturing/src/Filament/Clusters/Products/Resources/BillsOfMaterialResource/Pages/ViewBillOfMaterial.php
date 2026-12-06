<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\BillsOfMaterialResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\BillsOfMaterialResource;
use Systems365\Support\Filament\Concerns\HasRepeatableEntryColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewBillOfMaterial extends ViewRecord
{
    use HasRecordNavigationTabs, HasRepeatableEntryColumnManager;

    protected static string $resource = BillsOfMaterialResource::class;
}
