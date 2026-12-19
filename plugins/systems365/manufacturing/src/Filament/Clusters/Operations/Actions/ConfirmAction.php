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

class ConfirmAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'manufacturing.order.confirm';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('manufacturing::filament/clusters/operations/actions/confirm.label'))
            // UF-044c (upstream #1853): a view-only user must not confirm.
            ->authorize('update')
            ->requiresConfirmation()
            ->action(function (Order $record, Component $livewire): void {
                // try {
                ManufacturingFacade::confirmManufacturingOrder($record);

                $record->refresh();

                $livewire->updateForm();

                Notification::make()
                    ->success()
                    ->title(__('manufacturing::filament/clusters/operations/actions/confirm.notification.success.title'))
                    ->body(__('manufacturing::filament/clusters/operations/actions/confirm.notification.success.body'))
                    ->send();
                // } catch (Throwable $e) {
                //     Notification::make()
                //         ->danger()
                //         ->body($e->getMessage())
                //         ->send();

                //     $this->halt(shouldRollBackDatabaseTransaction: true);
                // }
            })
            ->hidden(fn () => $this->getRecord()->state !== ManufacturingOrderState::DRAFT);
    }
}
