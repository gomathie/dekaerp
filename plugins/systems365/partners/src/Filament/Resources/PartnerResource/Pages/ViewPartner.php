<?php

namespace Systems365\Partner\Filament\Resources\PartnerResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Partner\Filament\Resources\PartnerResource;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewPartner extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = PartnerResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('partners::filament/resources/partner/pages/view-partner.title');
    }

    protected function getHeaderActions(): array
    {
        return array_merge([
            ChatterAction::make()
                ->activityPlans($this->getRecord()->activityPlans())
                ->resource(static::$resource),
        ], PartnerSchemaRegistry::renderActions('view.header'), [
            EditAction::make(),
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('partners::filament/resources/partner/pages/view-partner.header-actions.delete.notification.title'))
                        ->body(__('partners::filament/resources/partner/pages/view-partner.header-actions.delete.notification.body')),
                ),
        ]);
    }
}
