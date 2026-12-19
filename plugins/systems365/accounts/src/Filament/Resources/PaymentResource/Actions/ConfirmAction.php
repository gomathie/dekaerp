<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Payment;
use Systems365\Account\Support\DocumentEditAccess;
use Throwable;

class ConfirmAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.payment.confirm';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/payment/actions/confirm-action.title'))
            ->color('primary')
            ->requiresConfirmation()
            ->databaseTransaction()
            // UF-044a: a view-only user could confirm this payment from its view
            // page. authorize(), not visible()/hidden(): a page may replace
            // those, and an unauthorized action can neither show nor be
            // mounted.
            ->authorize(fn (Payment $record, Component $livewire): bool => DocumentEditAccess::mayChange($record, $livewire))
            ->action(function (Payment $record, Component $livewire): void {
                // UF-044a: asked again when it runs; a hidden button is not a guard.
                if (! DocumentEditAccess::mayChange($record, $livewire)) {
                    DocumentEditAccess::notifyRefused();

                    $this->halt();
                }

                try {
                    $record = AccountFacade::postPayment($record);

                    if (! $record->move_id && in_array($record->state, [PaymentStatus::IN_PROCESS, PaymentStatus::PAID])) {
                        $record->generateJournalEntry();

                        $record->refresh();
                    }

                    AccountFacade::confirmMove($record->move);

                    $livewire->refreshFormData(['state']);
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $livewire->unmountAction();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->hidden(fn (Payment $record) => $record->state != PaymentStatus::DRAFT || $record->isPendingVerification());
    }
}
