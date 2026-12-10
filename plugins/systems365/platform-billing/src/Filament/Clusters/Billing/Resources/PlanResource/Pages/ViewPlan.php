<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\PlanResource\Actions\PlanRecordActions;

class ViewPlan extends ViewRecord
{
    protected static string $resource = PlanResource::class;

    protected function getHeaderActions(): array
    {
        return PlanRecordActions::make();
    }
}
