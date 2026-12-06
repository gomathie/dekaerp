<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\RouteResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\RouteResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewRoute extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = RouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('inventories::filament/clusters/configurations/resources/route/pages/view-route.header-actions.delete.notification.title'))
                        ->body(__('inventories::filament/clusters/configurations/resources/route/pages/view-route.header-actions.delete.notification.body')),
                ),
        ];
    }
}
