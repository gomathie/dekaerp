<?php

namespace Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Maintenance\Filament\Clusters\Maintenance\Resources\MaintenanceRequestResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewMaintenanceRequest extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = MaintenanceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('maintenance::filament/clusters/maintenance/resources/maintenance-request/pages/view-maintenance-request.header-actions.delete.notification.title'))
                        ->body(__('maintenance::filament/clusters/maintenance/resources/maintenance-request/pages/view-maintenance-request.header-actions.delete.notification.body')),
                ),
        ];
    }
}
