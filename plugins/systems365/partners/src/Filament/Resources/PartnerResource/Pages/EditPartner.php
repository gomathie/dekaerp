<?php

namespace Systems365\Partner\Filament\Resources\PartnerResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Partner\Filament\Resources\PartnerResource;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditPartner extends EditRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = PartnerResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('partners::filament/resources/partner/pages/edit-partner.title');
    }

    protected function getSavedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title(__('partners::filament/resources/partner/pages/edit-partner.notification.title'))
            ->body(__('partners::filament/resources/partner/pages/edit-partner.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return array_merge([
            ChatterAction::make()
                ->activityPlans($this->getRecord()->activityPlans())
                ->resource(static::$resource),
        ], PartnerSchemaRegistry::renderActions('edit.header'), [
            ViewAction::make(),
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('partners::filament/resources/partner/pages/edit-partner.header-actions.delete.notification.title'))
                        ->body(__('partners::filament/resources/partner/pages/edit-partner.header-actions.delete.notification.body')),
                ),
        ]);
    }
}
