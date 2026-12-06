<?php

namespace Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions as BaseActions;
use Systems365\Account\Models\Expense;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Chatter\Filament\Actions as ChatterActions;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Systems365\Support\Traits\RefreshesRecordState;

class EditJournalEntry extends EditRecord
{
    use HandlesCrossCompanyException;

    protected ?bool $hasDatabaseTransactions = true;

    use HasRecordNavigationTabs, HasRepeaterColumnManager;
    use RefreshesRecordState;

    protected static string $resource = JournalEntryResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (in_array($this->record->move_type, [MoveType::OUT_INVOICE, MoveType::OUT_REFUND])) {
            $this->redirect(InvoiceResource::getUrl('edit', ['record' => $this->record]));

            return;
        }

        if (in_array($this->record->move_type, [MoveType::IN_INVOICE, MoveType::IN_REFUND])) {
            $this->redirect(BillResource::getUrl('edit', ['record' => $this->record]));

            return;
        }

        // An expense's entry is changed from Expenses only (plan #10 Z2):
        // edited by hand here it would stay in the bank journal as a
        // free-form entry, which is what Z2 keeps out.
        if (Expense::ownsMove($this->record)) {
            $this->redirect(JournalEntryResource::getUrl('view', ['record' => $this->record]));

            return;
        }
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/invoice/pages/edit-invoice.notification.title'))
            ->body(__('accounts::filament/resources/invoice/pages/edit-invoice.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            ChatterActions\ChatterAction::make()
                ->resource($this->getResource())
                ->activityPlans($this->getRecord()->activityPlans()),
            BaseActions\ConfirmAction::make(),
            // Each base action already decides by state, through visible()
            // or hidden(); the other one is used here so that rule stays.
            BaseActions\CancelAction::make()->visible(fn ($record): bool => ! Expense::ownsMove($record)),
            BaseActions\ReverseAction::make()->hidden(fn ($record): bool => Expense::ownsMove($record)),
            BaseActions\ResetToDraftAction::make()->hidden(fn ($record): bool => Expense::ownsMove($record)),
            // UF-039: posted entries are refused by Move too; hide the button.
            DeleteAction::make()->visible(fn ($record): bool => $record->isDeletable() && ! Expense::ownsMove($record)),
        ];
    }

    protected function afterSave(): void
    {
        AccountFacade::computeAccountMove($this->getRecord());

        $this->refreshRecordState();
    }

    public function refreshFormData(array $statePaths): void
    {
        parent::refreshFormData($statePaths);

        $this->rememberData();
    }
}
