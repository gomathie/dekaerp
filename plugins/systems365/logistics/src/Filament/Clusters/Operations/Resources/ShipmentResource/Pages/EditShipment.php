<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Services\ShipmentTotals;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditShipment extends EditRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = ShipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        app(ShipmentTotals::class)->recalculate($this->getRecord());
    }
}
