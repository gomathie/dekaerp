<?php

namespace Systems365\Account\Filament\Resources\CreditNoteResource\Pages;

use Filament\Notifications\Notification;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\CreateInvoice as CreateRecord;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreateCreditNote extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = CreditNoteResource::class;

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/credit-note/pages/create-credit-note.notification.title'))
            ->body(__('accounts::filament/resources/credit-note/pages/create-credit-note.notification.body'));
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['move_type'] ??= MoveType::OUT_REFUND->value;

        $this->form->fill($this->data);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['move_type'] ??= MoveType::OUT_REFUND;

        return $data;
    }

    protected function afterCreate(): void
    {
        AccountFacade::computeAccountMove($this->getRecord());
    }
}
