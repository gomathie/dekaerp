<?php

namespace Systems365\Account\Filament\Resources\CreditNoteResource\Pages;

use Filament\Actions\Action;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions as BaseActions;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice as ViewRecord;

class ViewCreditNote extends ViewRecord
{
    protected static string $resource = CreditNoteResource::class;

    protected function getHeaderActions(): array
    {
        $predefinedActions = parent::getHeaderActions();

        // The invoice page also returns ActionGroups (the More menus), which
        // have no name: calling getName() on one made every credit note's
        // view page fail. Groups pass through unchanged.
        $predefinedActions = collect($predefinedActions)->filter(function ($action) {
            if (! $action instanceof Action) {
                return true;
            }

            return ! in_array($action->getName(), [
                'customers.invoice.set-as-checked',
                'customers.invoice.credit-note',
            ]);
        })->map(function ($action) {
            if ($action instanceof Action && $action->getName() == 'customers.invoice.preview') {
                return BaseActions\PreviewAction::make()
                    ->modalHeading(__('accounts::filament/resources/credit-note/pages/view-credit-note.header-actions.preview.modal-heading'))
                    ->setTemplate('accounts::credit-note/actions/preview.index');
            }

            return $action;
        })
            ->values()
            ->all();

        return $predefinedActions;
    }
}
