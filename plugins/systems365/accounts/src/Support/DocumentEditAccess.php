<?php

namespace Systems365\Account\Support;

use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Who may change an accounting document's state from a screen (UF-044a,
 * upstream #1816; UF-044b, #1813).
 *
 * Confirm, Cancel, Reset to draft, Set as checked, Mark as sent and Reverse
 * on invoices, bills, credit notes, refunds, journal entries and payments, and
 * Add / Unlink in the invoice totals box, change the books. They hid by state
 * only, so a user whose role grants only "view" could post, cancel or reverse
 * a document from its view page. The rule is the one the edit page itself
 * uses: the page's resource `canEdit($record)` (as sales
 * `ConfirmAction::mayConfirm()`). Every action asks it for visibility and
 * again when it runs, because a hidden button is not a guard.
 *
 * Pay keeps its own rule (`QuickPayment::mayRecordPayment()`); do not fold it
 * in here.
 */
final class DocumentEditAccess
{
    /**
     * The page's resource decides, so each plugin's own policy and
     * permission names apply (accounts, invoices, accounting, sales,
     * purchases). A caller with no resource page behind it (the totals box)
     * asks the record's own policy, which is what `canEdit()` asks too. No
     * policy or no user means no: `Gate::allows()` fails closed.
     */
    public static function mayChange(Model $record, mixed $livewire = null): bool
    {
        $resource = self::resourceOf($livewire);

        if ($resource !== null) {
            return $resource::canEdit($record);
        }

        return Gate::allows('update', $record);
    }

    /**
     * The one refusal a screen shows. A notice, not an exception: a crafted
     * call must not become a 500 in Sentry.
     */
    public static function notifyRefused(string $key = 'refused'): void
    {
        Notification::make()
            ->warning()
            ->title(__('accounts::system.document-edit.'.$key))
            ->send();
    }

    /**
     * @return class-string|null
     */
    public static function resourceOf(mixed $livewire): ?string
    {
        if (is_object($livewire) && method_exists($livewire, 'getResource')) {
            return $livewire::getResource();
        }

        return null;
    }
}
