<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Pages;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Systems365\Support\Filament\Actions\CompanyMailServerAction;
use Systems365\Support\Filament\Resources\CompanyResource;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getSavedNotification(): Notification
    {
        return Notification::make()
            ->success()
            ->title(__('support::filament/resources/company/pages/edit-company.notification.title'))
            ->body(__('support::filament/resources/company/pages/edit-company.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            CompanyMailServerAction::make(),
            DeleteAction::make()
                ->hidden(fn () => User::where('default_company_id', $this->record->id)->exists())
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('support::filament/resources/company/pages/edit-company.header-actions.delete.notification.title'))
                        ->body(__('support::filament/resources/company/pages/edit-company.header-actions.delete.notification.body'))
                ),
        ];
    }
}
