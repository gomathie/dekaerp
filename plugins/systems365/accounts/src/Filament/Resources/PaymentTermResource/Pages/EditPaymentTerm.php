<?php

namespace Systems365\Account\Filament\Resources\PaymentTermResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Systems365\Account\Enums\DueTermValue;
use Systems365\Account\Filament\Resources\PaymentTermResource;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditPaymentTerm extends EditRecord
{
    use HasRecordNavigationTabs, HasRepeaterColumnManager;

    protected static string $resource = PaymentTermResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/payment-term/pages/edit-payment-term.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/payment-term/pages/edit-payment-term.header-actions.delete.notification.body'))
                ),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/payment-term/pages/edit-payment-term.notification.success.title'))
            ->body(__('accounts::filament/resources/payment-term/pages/edit-payment-term.notification.success.body'));
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $data;
    }

    protected function beforeSave(): void
    {
        $this->validateDueTerms($this->data['dueTerms'] ?? []);
    }

    protected function validateDueTerms(array $dueTerms): void
    {
        $totalPercent = collect($dueTerms)
            ->where('value', DueTermValue::PERCENT)
            ->sum('value_amount');

        if ($totalPercent != 100) {
            Notification::make()
                ->danger()
                ->title(__('accounts::filament/resources/payment-term/pages/edit-payment-term.notification.validation-error.title'))
                ->body(__('accounts::filament/resources/payment-term/pages/edit-payment-term.notification.validation-error.body'))
                ->send();

            $this->halt();
        }
    }
}
