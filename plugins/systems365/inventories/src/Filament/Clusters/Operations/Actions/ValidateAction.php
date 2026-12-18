<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Systems365\Inventory\Enums\CreateBackorder;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Services\TransferValidator;
use Throwable;

class ValidateAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    /**
     * @var array<int, Collection>
     */
    protected array $shortfallsByOperation = [];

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
            // UF-044i (owner 2026-12-17: "warn, still allow"): shipping more
            // than is on hand opens the confirmation with a warning naming
            // each product and what is on hand. Validate still goes through:
            // never turn this into a refusal without asking the owner.
            ->requiresConfirmation(fn (Operation $record) => $this->shouldAskBackOrder($record)
                || $this->shortfalls($record)->isNotEmpty())
            ->modalHeading(fn (Operation $record) => match (true) {
                $this->shouldAskBackOrder($record)        => __('inventories::filament/clusters/operations/actions/validate.modal-heading'),
                $this->shortfalls($record)->isNotEmpty()  => __('inventories::filament/clusters/operations/actions/validate.shortfall.heading'),
                default                                   => null,
            })
            ->modalDescription(fn (Operation $record) => $this->modalDescriptionFor($record))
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

    /**
     * @return Collection<int, array{product: string, location: string, on_hand: float, quantity: float, uom: string}>
     */
    private function shortfalls(Operation $record): Collection
    {
        return $this->shortfallsByOperation[$record->getKey()] ??= app(TransferValidator::class)->shortfalls($record);
    }

    private function modalDescriptionFor(Operation $record): ?Htmlable
    {
        $lines = $this->shortfalls($record)
            ->map(fn (array $shortfall): string => __('inventories::filament/clusters/operations/actions/validate.shortfall.line', [
                'product'  => $shortfall['product'],
                'quantity' => $this->formatQuantity($shortfall['quantity']),
                'on_hand'  => $this->formatQuantity($shortfall['on_hand']),
                'uom'      => $shortfall['uom'],
                'location' => $shortfall['location'],
            ]))
            ->all();

        if ($lines !== []) {
            $lines[] = __('inventories::filament/clusters/operations/actions/validate.shortfall.footer');
        }

        if ($this->shouldAskBackOrder($record)) {
            $lines[] = __('inventories::filament/clusters/operations/actions/validate.modal-description');
        }

        if ($lines === []) {
            return null;
        }

        // Product and location names are user text: each line is escaped.
        return new HtmlString(implode('<br>', array_map(fn (string $line): string => e($line), $lines)));
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 4, '.', ''), '0'), '.');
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
