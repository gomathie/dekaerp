<?php

namespace Systems365\Accounting\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Support\Facades\Route;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Move;
use Systems365\Accounting\Filament\Clusters\Accounting;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource;

/**
 * IZ-7 (invoice parity plan, Zoho's "View journal entry"), in the customer invoice's
 * More menu. Opens the invoice's own entry on the Journal Entries screen.
 *
 * Contributed by Accounting through `InvoiceSchemaRegistry` slot
 * `view.more`: Accounts must not name Accounting.
 */
class ViewJournalEntryAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.view-journal-entry';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('accounting::invoice-actions.view-journal-entry'))
            ->icon('heroicon-o-book-open')
            ->visible(fn (Move $record): bool => static::offeredFor($record))
            ->url(fn (Move $record): string => JournalEntryResource::getUrl('view', ['record' => $record->getKey()]));
    }

    /**
     * Only for someone who may open journal entries in a company with
     * Accounting, and only for a posted invoice (a draft has no entry yet). The route
     * check is the rule for any link to a resource (AGENTS, DEKAERP-2J).
     */
    public static function offeredFor(Move $record): bool
    {
        return $record->state === MoveState::POSTED
            && Route::has(JournalEntryResource::getRouteBaseName().'.view')
            && Accounting::canAccess()
            && JournalEntryResource::canViewAny();
    }
}
