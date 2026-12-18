<?php

namespace Systems365\Manufacturing\Filament\Clusters\Operations\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Facades\Manufacturing as ManufacturingFacade;
use Systems365\Manufacturing\Models\Order;
use Throwable;

class CancelAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'manufacturing.order.cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('manufacturing::filament/clusters/operations/actions/cancel.label'))
            // UF-044c (upstream #1853): hidden by state only, a view-only user
            // (the Production operator template) could cancel the order.
            // authorize() also hides it and refuses a crafted call.
            ->authorize('update')
            ->color('gray')
            ->requiresConfirmation()
            ->action(function (Order $record, Component $livewire): void {
                try {
                    $record = ManufacturingFacade::cancelManufacturingOrder($record);

                    $livewire->updateForm();

                    Notification::make()
                        ->success()
                        ->title(__('manufacturing::filament/clusters/operations/actions/cancel.notification.success.title'))
                        ->body(__('manufacturing::filament/clusters/operations/actions/cancel.notification.success.body'))
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->hidden(fn () => in_array($this->getRecord()->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]));
    }
}
