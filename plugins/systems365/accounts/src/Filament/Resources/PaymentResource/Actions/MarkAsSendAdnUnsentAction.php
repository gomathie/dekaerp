<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Actions;

use Filament\Actions\Action;
use Livewire\Component;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Models\Payment;
use Systems365\Account\Support\DocumentEditAccess;

class MarkAsSendAdnUnsentAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.payment.mark-as-sent-or-unsent';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn (Payment $record) => $record->is_sent ? __('accounts::filament/resources/payment/actions/set-as-send-and-unsend-action.unmark-as-sent') : __('accounts::filament/resources/payment/actions/set-as-send-and-unsend-action.mark-as-sent'))
            ->color('gray')
            // UF-044a: a view-only user could mark as sent this payment from its view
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

                $record->is_sent = ! $record->is_sent;
                $record->save();

                $livewire->refreshFormData(['state']);
            })
            ->hidden(function (Payment $record) {
                return $record->state !== PaymentStatus::IN_PROCESS
                    || ($record->paymentMethodLine?->paymentMethod?->code ?? '') !== 'manual';
            });
    }
}
