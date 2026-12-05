<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Operation;
use Throwable;

class CancelAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'inventories.operations.cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('inventories::filament/clusters/operations/actions/cancel.label'))
            ->color('gray')
            ->requiresConfirmation()
            ->action(function (Operation $record, Component $livewire): void {
                // UF-040: cancelling needs the same update right as validating.
                if (! $record->mayBeProcessedBy(auth()->user())) {
                    Notification::make()
                        ->danger()
                        ->body(__('inventories::filament/clusters/operations/actions/cancel.not-allowed'))
                        ->send();

                    $livewire->unmountAction();

                    $this->halt();
                }

                try {
                    Inventory::cancelTransfer($record);

                    $livewire->updateForm();
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $livewire->unmountAction();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->visible(fn () => ! in_array($this->getRecord()->state, [
                OperationState::DONE,
                OperationState::CANCELED,
            ]) && $this->getRecord()->mayBeProcessedBy(auth()->user()));
    }
}
