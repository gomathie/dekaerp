<?php

namespace Systems365\Account\Filament\Resources\JournalResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Enums\CommunicationStandard;
use Systems365\Account\Enums\CommunicationType;
use Systems365\Account\Filament\Resources\JournalResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditJournal extends EditRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = JournalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/journal/pages/edit-journal.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/journal/pages/edit-journal.header-actions.delete.notification.body'))
                ),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/journal/pages/edit-journal.notification.title'))
            ->body(__('accounts::filament/resources/journal/pages/edit-journal.notification.body'));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['creator_id'] = Auth::user()->id;

        $data['invoice_reference_type'] = $data['invoice_reference_type'] ?? CommunicationType::INVOICE->value;
        $data['invoice_reference_model'] = $data['invoice_reference_model'] ?? CommunicationStandard::AUREUS->value;

        return $data;
    }
}
