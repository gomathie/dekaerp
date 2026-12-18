<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Actions;

use Filament\Actions\Action;
use Livewire\Component;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Models\Payment;
use Systems365\Account\Support\DocumentEditAccess;

class CancelAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.payment.cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/payment/actions/cancel-action.title'))
            ->color('gray')
            ->requiresConfirmation()
            // UF-044a: a view-only user could cancel this payment from its view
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

                $record->state = PaymentStatus::CANCELED;
                $record->save();

                $record->move?->delete();

                $livewire->refreshFormData(['state']);
            })
            ->visible(fn (Payment $record) => $record->state === PaymentStatus::DRAFT);
    }
}
