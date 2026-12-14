<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource;

/**
 * IZ-7 (invoice parity plan, Zoho's "Make recurring"), in the invoice's More menu.
 * Opens a new recurring invoice filled in from this invoice; nothing is
 * saved until the person saves that form, with all of its own checks.
 *
 * Contributed by Invoices through `InvoiceSchemaRegistry` slot `view.more`:
 * recurring invoices belong to Invoices, which Accounts must not name.
 */
class MakeRecurringAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.make-recurring';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('invoices::recurring.actions.make-recurring'))
            ->icon('heroicon-o-arrow-path')
            ->visible(fn (Move $record): bool => static::offeredFor($record))
            ->url(fn (Move $record): string => RecurringInvoiceTemplateResource::getUrl('create', ['from_invoice' => $record->getKey()]));
    }

    /**
     * The template form creates in the current company, so only an invoice
     * of that company is offered.
     */
    public static function offeredFor(Move $record): bool
    {
        return $record->move_type === MoveType::OUT_INVOICE
            && $record->state !== MoveState::CANCEL
            && (int) $record->company_id === (int) current_company_id()
            && RecurringInvoiceTemplateResource::canAccess()
            && RecurringInvoiceTemplateResource::canCreate();
    }
}
