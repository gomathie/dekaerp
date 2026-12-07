<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Filament\PartnerContributions;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\Concerns\SendsMessage;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Schemas\MessageForm;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;

class CreateMessage extends CreateRecord
{
    use SendsMessage;

    protected static string $resource = MessageResource::class;

    protected static bool $canCreateAnother = false;

    /** Set by the Send button; Save draft leaves it false. */
    public bool $sendAfterCreate = false;

    public function mount(): void
    {
        parent::mount();

        // "Send message" on a contact's page opens the form with that
        // customer chosen. The id is checked like any other choice.
        $partnerId = (int) request()->query('partner');

        if ($partnerId && MessageForm::partnerLabels([$partnerId], null) !== []) {
            $this->form->fill([
                ...$this->data,
                'audience'    => Audience::One->value,
                'partner_ids' => [$partnerId],
            ]);

            return;
        }

        // "Send message" on the Contacts list opens the form with the
        // contacts ticked there. takePicked() checks them again against the
        // current company, and the form's own rule checks them on save.
        $picked = PartnerContributions::takePicked();

        if ($picked !== []) {
            $this->form->fill([
                ...$this->data,
                'audience'    => count($picked) === 1 ? Audience::One->value : Audience::Picked->value,
                'partner_ids' => $picked,
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->testAction(),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->configureSendAction(Action::make('send'))
                ->action(function (): void {
                    $this->sendAfterCreate = true;
                    $this->create();
                }),
            $this->getCreateFormAction()
                ->label(__('customer-messages::messages.send.save-draft'))
                ->color('gray'),
            $this->getCancelFormAction(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_id'] = CustomerMessageAccess::currentCompanyId();

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->sendAfterCreate && ! $this->scheduleSaved($this->record)) {
            $this->sendAfterCreate = false;

            // Undo the create: a refused send leaves no draft behind.
            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
