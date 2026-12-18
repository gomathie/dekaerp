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

class PlanAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'manufacturing.order.plan';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('manufacturing::filament/clusters/operations/actions/plan.label'))
            // UF-044c (upstream #1853): a view-only user must not plan.
            ->authorize('update')
            ->requiresConfirmation()
            ->action(function (Order $record, Component $livewire): void {
                try {
                    $record = ManufacturingFacade::planManufacturingOrder($record);

                    $record->refresh();

                    $livewire->updateForm();

                    Notification::make()
                        ->success()
                        ->title(__('manufacturing::filament/clusters/operations/actions/plan.notification.success.title'))
                        ->body(__('manufacturing::filament/clusters/operations/actions/plan.notification.success.body'))
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->danger()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->visible(fn (Order $record) => ! in_array($record->state, [ManufacturingOrderState::DRAFT, ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]) && ! $record->is_planned);
    }
}
