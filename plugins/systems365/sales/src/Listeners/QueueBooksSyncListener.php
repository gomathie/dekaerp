<?php

namespace Systems365\Sale\Listeners;

use Illuminate\Support\Facades\DB;
use Systems365\Account\Events\MoveConfirmed;
use Systems365\Account\Events\MoveDeleted;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Account\Models\Payment;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Package;
use Systems365\Sale\Services\BooksSync\BooksSync;
use Throwable;

/**
 * Puts what staff confirm, change or delete in the Zoho Books outbox
 * (docs/planned/10-zoho-books-sync-plan.md).
 *
 * ZS-D7: this must never stop the clerk's own save. Anything that goes
 * wrong here is reported and swallowed; the record is saved in DEKA either
 * way.
 */
class QueueBooksSyncListener
{
    /**
     * Customer invoices: confirmed, cancelled, reset to draft, deleted.
     */
    public function handle(object $event): void
    {
        $this->safely(fn () => app(BooksSync::class)->invoiceChanged($event->move, match (true) {
            $event instanceof MoveConfirmed => 'push',
            $event instanceof MoveDeleted   => 'delete',
            default                         => 'void',
        }));
    }

    /**
     * Payments, expenses, contacts and payment applications.
     *
     * Registered on "eloquent.saved: *" and "eloquent.deleted: *" because
     * Eloquent names a model event after the exact class, and each plugin
     * saves its own subclass (Invoice\Payment, Accounting\Payment, seven
     * Partner classes): a listener on the base class alone never hears
     * them. It runs for every model saved, so it leaves at once for any
     * other class.
     *
     * @param  array<int, mixed>  $payload
     */
    public function model(string $event, array $payload): void
    {
        $model = $payload[0] ?? null;

        if (! $model instanceof Payment && ! $model instanceof Expense && ! $model instanceof Partner && ! $model instanceof PartialReconcile) {
            return;
        }

        $this->safely(fn () => app(BooksSync::class)->noticed($model, str_starts_with($event, 'eloquent.deleted')));
    }

    protected function safely(callable $callback): void
    {
        if (! Package::isPluginInstalled('sales')) {
            return;
        }

        try {
            // Inside the clerk's own transaction this is a savepoint: on
            // PostgreSQL one failed statement would otherwise abort the
            // whole transaction, caught exception or not.
            DB::transaction($callback);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
