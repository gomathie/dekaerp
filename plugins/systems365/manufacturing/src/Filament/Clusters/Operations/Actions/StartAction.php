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

class StartAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'manufacturing.order.start';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('manufacturing::filament/clusters/operations/actions/start.label'))
            // UF-044c (upstream #1853): a view-only user must not start.
            ->authorize('update')
            ->requiresConfirmation()
            ->color('gray')
            ->action(function (Order $record, Component $livewire): void {
                try {
                    $record = ManufacturingFacade::startManufacturingOrder($record);

                    $livewire->updateForm();

                    Notification::make()
                        ->success()
                        ->title(__('manufacturing::filament/clusters/operations/actions/start.notification.success.title'))
                        ->body(__('manufacturing::filament/clusters/operations/actions/start.notification.success.body'))
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->visible(fn (Order $record) => ! in_array($record->state, [ManufacturingOrderState::DRAFT, ManufacturingOrderState::PROGRESS, ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]));
    }
}
