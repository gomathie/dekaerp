<?php

namespace Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource;
use Systems365\PlatformBilling\Filament\Clusters\Billing\Resources\SubscriptionResource\Actions\SubscriptionRecordActions;

class ViewSubscription extends ViewRecord
{
    protected static string $resource = SubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return SubscriptionRecordActions::make();
    }
}
