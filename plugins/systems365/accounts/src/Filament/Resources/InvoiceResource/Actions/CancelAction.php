<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\DocumentEditAccess;
use Throwable;

class CancelAction extends Action
{
    protected bool|Closure $hasDatabaseTransactions = true;

    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.cancel';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounts::filament/resources/invoice/actions/cancel-action.title'))
            ->color('gray')
            // One step for a posted document (UX finding, 2026-12-04): it used
            // to need Reset to draft, then Cancel. It asks why, as reset does
            // (A2b). MoveWorkflow::cancel() refuses a blank reason and a
            // document with a payment or credit applied.
            ->schema(fn (Move $record): array => $record->state === MoveState::POSTED ? [
                Textarea::make('reason')
                    ->label(__('accounts::account-manager.change-reason.field'))
                    ->helperText(__('accounts::account-manager.change-reason.helper'))
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ] : [])
            ->modalHeading(fn (Move $record): ?string => $record->state === MoveState::POSTED
                ? __('accounts::filament/resources/invoice/actions/cancel-action.modal.heading')
                : null)
            ->modalDescription(fn (Move $record): ?string => $record->state === MoveState::POSTED
                ? __('accounts::filament/resources/invoice/actions/cancel-action.modal.description')
                : null)
            ->modalSubmitActionLabel(__('accounts::filament/resources/invoice/actions/cancel-action.modal.submit'))
            // "Close", not "Cancel", for dismissing the dialog: the same word
            // for both was read as cancelling the document (2026-12-04).
            ->modalCancelActionLabel(__('filament-actions::view.single.modal.actions.close.label'))
            ->action(function (Move $record, Component $livewire, array $data): void {
                // UF-044a: a hidden button is not a guard.
                if (! DocumentEditAccess::mayChange($record, $livewire)) {
                    DocumentEditAccess::notifyRefused();

                    $this->halt();
                }

                try {
                    $record = AccountFacade::cancelMove($record, $data['reason'] ?? null);

                    $livewire->refreshFormData(['state', 'parent_state']);

                    $livewire->dispatch('refreshInvoiceSummary');
                } catch (Throwable $e) {
                    Notification::make()
                        ->warning()
                        ->body($e->getMessage())
                        ->send();

                    $this->halt(shouldRollBackDatabaseTransaction: true);
                }
            })
            ->visible(fn (Move $record): bool => in_array($record->state, [MoveState::DRAFT, MoveState::POSTED]))
            // UF-044a: a view-only user could cancel the document. authorize(),
            // not visible(): pages replace visible() with their own condition
            // (Accounting's journal entries), and an unauthorized action can
            // neither show nor be mounted.
            ->authorize(fn (Move $record, Component $livewire): bool => DocumentEditAccess::mayChange($record, $livewire));
    }
}
