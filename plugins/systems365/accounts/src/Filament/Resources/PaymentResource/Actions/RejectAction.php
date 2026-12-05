<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Actions;

use Filament\Actions\Action;
use Livewire\Component;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Models\Payment;

class RejectAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.payment.reject';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/payment/actions/reject-action.title'))
            ->color('danger')
            ->requiresConfirmation()
            ->action(function (Payment $record, Component $livewire): void {
                $record->state = PaymentStatus::REJECTED;
                $record->save();

                $livewire->refreshFormData(['state']);
            })
            ->hidden(fn (Payment $record) => true || $record->state != PaymentStatus::IN_PROCESS);
    }
}
