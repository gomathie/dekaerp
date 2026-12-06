<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\Concerns\SendsMessage;

class EditMessage extends EditRecord
{
    use SendsMessage;

    protected static string $resource = MessageResource::class;

    /** Set by the Send button; Save leaves a draft a draft. */
    public bool $sendAfterSave = false;

    protected function getHeaderActions(): array
    {
        return [
            $this->testAction(),
            DeleteAction::make()
                ->iconButton()
                ->tooltip(__('customer-messages::messages.table.actions.delete')),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->configureSendAction(Action::make('send'))
                ->action(function (): void {
                    $this->sendAfterSave = true;
                    $this->save();
                }),
            $this->getSaveFormAction()
                ->label(fn (): string => $this->record->status === MessageStatus::Scheduled
                    ? __('customer-messages::messages.send.save-scheduled')
                    : __('customer-messages::messages.send.save-draft'))
                ->color('gray'),
            $this->getCancelFormAction(),
        ];
    }

    /**
     * A scheduled message stays scheduled when it is changed, so its checks
     * run again (a new time, a removed SMS provider, no customers left).
     */
    protected function afterSave(): void
    {
        $reschedule = $this->sendAfterSave || $this->record->status === MessageStatus::Scheduled;

        if ($reschedule && ! $this->scheduleSaved($this->record)) {
            $this->sendAfterSave = false;

            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
