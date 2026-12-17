<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\DriverCollections;
use Throwable;

/**
 * Cashier verification of a pending Mobile Money payment (D-WF-7).
 * The service repeats the ability check because Gate::before skips policies.
 */
class VerifyMomoAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.payment.verify-momo';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::collections.verify'))
            ->color('success')
            ->requiresConfirmation()
            ->databaseTransaction()
            ->visible(fn (Payment $record): bool => $record->isPendingVerification()
                && (auth()->user()?->can(DriverCollections::VERIFY_PERMISSION) ?? false))
            ->action(function (Payment $record, Component $livewire): void {
                try {
                    app(DriverCollections::class)->verifyMomo($record);
                    $livewire->refreshFormData(['state']);
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $livewire->unmountAction();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            });
    }
}
