<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Inventory\Enums\CreateBackorder;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Operation;
use Throwable;

class ValidateAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'inventories.operations.validate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('inventories::filament/clusters/operations/actions/validate.label'))
            ->color(function (Operation $record) {
                if (in_array($record->state, [OperationState::DRAFT, OperationState::CONFIRMED])) {
                    return 'gray';
                }

                return 'primary';
            })
            ->requiresConfirmation(fn (Operation $record) => $this->shouldAskBackOrder($record))
            ->modalHeading(fn (Operation $record) => $this->shouldAskBackOrder($record)
                ? __('inventories::filament/clusters/operations/actions/validate.modal-heading')
                : null)
            ->modalDescription(fn (Operation $record) => $this->shouldAskBackOrder($record)
                ? __('inventories::filament/clusters/operations/actions/validate.modal-description')
                : null)
            ->extraModalFooterActions(fn (Operation $record) => $this->shouldAskBackOrder($record) ? [
                Action::make('no-backorder')
                    ->label(__('inventories::filament/clusters/operations/actions/validate.extra-modal-footer-actions.no-backorder.label'))
                    ->color('danger')
                    ->cancelParentActions()
                    ->databaseTransaction()
                    ->action(function (Operation $record, Component $livewire): void {
                        $this->executeDoneTransfer($record, $livewire, cancelBackOrder: true);
                    }),
            ] : [])
            ->action(function (Operation $record, Component $livewire): void {
                $this->executeDoneTransfer(
                    $record,
                    $livewire,
                    cancelBackOrder: $record->operationType->create_backorder === CreateBackorder::NEVER,
                );
            })
            // UF-040: hidden only by state, a view-only user could receive
            // or ship goods. The same rule is asked again before executing.
            ->hidden(function (Operation $record) {
                return in_array($record->state, [
                    OperationState::DONE,
                    OperationState::CANCELED,
                ]) || ! $record->mayBeProcessedBy(auth()->user());
            });
    }

    public function canCreateBackOrder(Operation $record): bool
    {
        if ($record->operationType->create_backorder === CreateBackorder::NEVER) {
            return false;
        }

        return $record->moves->sum('product_uom_qty') > $record->moves->sum('quantity');
    }

    private function shouldAskBackOrder(Operation $record): bool
    {
        return $record->operationType->create_backorder === CreateBackorder::ASK
            && $this->canCreateBackOrder($record);
    }

    private function executeDoneTransfer(Operation $record, Component $livewire, bool $cancelBackOrder = false): void
    {
        if (! $record->mayBeProcessedBy(auth()->user())) {
            Notification::make()
                ->danger()
                ->body(__('inventories::filament/clusters/operations/actions/validate.not-allowed'))
                ->send();

            $livewire->unmountAction();

            $this->halt(shouldRollBackDatabaseTransaction: true);
        }

        try {
            InventoryFacade::completeTransfer($record, $cancelBackOrder);

            $livewire->updateForm();
        } catch (Throwable $e) {
            Notification::make()
                ->danger()
                ->body($e->getMessage())
                ->send();

            $livewire->unmountAction();

            $this->halt(shouldRollBackDatabaseTransaction: true);
        }
    }
}
