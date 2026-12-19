<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Livewire\Component;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\DocumentEditAccess;

class SetAsCheckedAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.set-as-checked';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('Set as checked'))
            ->label(__('accounts::filament/resources/invoice/actions/set-as-checked-action.title'))
            ->color('gray')
            // UF-044a: a view-only user could mark a document checked. See
            // ConfirmAction for why authorize() and not hidden().
            ->authorize(fn (Move $record, Component $livewire): bool => DocumentEditAccess::mayChange($record, $livewire))
            ->action(function (Move $record, Component $livewire): void {
                if (! DocumentEditAccess::mayChange($record, $livewire)) {
                    DocumentEditAccess::notifyRefused();

                    $this->halt();
                }

                $record = AccountFacade::setAsCheckedMove($record);

                $livewire->refreshFormData(['checked']);
            })
            ->hidden(function (Move $record) {
                return
                    $record->checked
                    || $record->state == MoveState::DRAFT;
            });
    }
}
