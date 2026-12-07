<?php

namespace Systems365\Sale\Services\BooksSync;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Account\Models\Payment;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Jobs\SendBooksSync;
use Systems365\Sale\Models\BooksConnection;
use Systems365\Sale\Models\BooksSyncItem;
use Systems365\Sale\Models\ZohoImportRecord;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * Sending a company's confirmed work to its Zoho Books, one way
 * (docs/planned/10-zoho-books-sync-plan.md). Every rule is here: who may
 * connect, what is queued, how it is sent and what happens when it fails.
 *
 * Scoped per request (see SaleServiceProvider): it remembers which
 * companies are connected, so a save in a company that is not costs one
 * query for the whole request.
 */
class BooksSync
{
    protected const LANG = 'sales::filament/pages/books-sync';

    /**
     * Minutes before the second, third and fourth automatic try.
     */
    protected const RETRY_AFTER = [5, 30, 180];

    /**
     * Link type that remembers which Zoho organisation a company's links
     * belong to.
     */
    public const ORGANIZATION_LINK = 'organization';

    /**
     * Seconds one queue step may work. Laravel Cloud gives a scaled-down
     * worker 90 s and delivers at least once, so a step stays well under
     * that and queues the next (the import's steps work the same way).
     */
    public static float $stepSeconds = 40;

    /**
     * @var array<int, BooksConnection|false>
     */
    protected array $connections = [];

    /**
     * @var array<int, true>
     */
    protected array $dispatched = [];

    public function __construct(protected ZohoBooksClient $client, protected ZohoBooksPusher $pusher) {}

    /**
     * Who may connect, disconnect and retry: an active Super Admin, or a
     * Company Admin who is a member of that company. Membership is the
     * tenant boundary: a global Company Admin role is true for every id.
     */
    public function mayManage(mixed $user, ?int $companyId): bool
    {
        if (! $user instanceof User || ! $user->is_active || ! $companyId) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isCompanyAdmin($companyId)
            && $user->allowedCompanies()->withoutGlobalScopes()->where('companies.id', $companyId)->exists();
    }

    public function connection(int $companyId): ?BooksConnection
    {
        $this->connections[$companyId] ??= BooksConnection::query()->where('company_id', $companyId)->first() ?? false;

        return $this->connections[$companyId] ?: null;
    }

    /**
     * Start Zoho's sign-in: the address to send the administrator to. The
     * state is random and remembered with the company and the user, so the
     * answer is accepted only from the same person for the same company.
     */
    public function authorizeUrl(User $user, int $companyId, string $redirectUri): string
    {
        $this->assertMayManage($user, $companyId);

        if (! ZohoBooksClient::configured()) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.not-configured')]);
        }

        $state = Str::random(40);

        session(['books-sync.state' => ['value' => $state, 'company' => $companyId, 'user' => $user->id]]);

        return $this->client->authorizeUrl($state, $redirectUri);
    }

    /**
     * Zoho sent the administrator back with a one-time code.
     */
    public function completeAuthorization(User $user, int $companyId, string $state, string $code, ?string $location, string $redirectUri): BooksConnection
    {
        $this->assertMayManage($user, $companyId);

        $expected = session()->pull('books-sync.state');

        // Fail closed: no remembered state, another person, another company
        // or another value all mean this answer is not ours.
        if (! is_array($expected)
            || ! hash_equals((string) ($expected['value'] ?? ''), $state)
            || (int) ($expected['company'] ?? 0) !== $companyId
            || (int) ($expected['user'] ?? 0) !== (int) $user->id) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.state')]);
        }

        try {
            $tokens = $this->client->exchangeCode($code, $location, $redirectUri);

            // Listing the organisations is the test call. It runs on a
            // copy that is not saved: a sign-in that fails must leave a
            // working connection exactly as it was.
            $trial = (new BooksConnection)->forceFill(['company_id' => $companyId, 'provider' => BooksConnection::PROVIDER_ZOHO, 'options' => $tokens]);
            $organizations = $this->client->for($trial)->organizations();
        } catch (BooksSyncException $exception) {
            throw ValidationException::withMessages(['connection' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            // Never a 500 on an address that still carries the one-time code.
            report($exception);

            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.unexpected')]);
        }

        if ($organizations === []) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.no-organization')]);
        }

        $connection = BooksConnection::query()->where('company_id', $companyId)->first()
            ?? (new BooksConnection)->forceFill(['company_id' => $companyId]);
        $connection->forceFill([
            'provider'          => BooksConnection::PROVIDER_ZOHO,
            'options'           => $tokens + ['organizations' => $organizations],
            'status'            => BooksConnection::PENDING,
            'organization_id'   => null,
            'organization_name' => null,
            'connected_by'      => $user->id,
            'paused_until'      => null,
            'last_error'        => null,
        ])->save();

        unset($this->connections[$companyId]);

        if (count($organizations) === 1) {
            return $this->chooseOrganization($user, $companyId, $organizations[0]['id']);
        }

        return $connection;
    }

    /**
     * Which of the sign-in's organisations this company sends to. Only one
     * that Zoho listed for this sign-in is accepted.
     */
    public function chooseOrganization(User $user, int $companyId, string $organizationId): BooksConnection
    {
        $this->assertMayManage($user, $companyId);

        $connection = BooksConnection::query()->where('company_id', $companyId)->first();
        $organization = collect($connection?->options['organizations'] ?? [])->firstWhere('id', $organizationId);

        if (! $connection || ! $organization) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.organization')]);
        }

        // The links (which Zoho id a DEKA record has) belong to one Zoho
        // organisation. Sending to another one would update or delete
        // records by ids that are not its own.
        $known = ZohoImportRecord::query()->where('company_id', $companyId)->where('zoho_type', self::ORGANIZATION_LINK)->value('zoho_id');

        if ($known !== null && $known !== (string) $organization['id']) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.other-organization')]);
        }

        if ($known === null) {
            ZohoImportRecord::query()->create(['company_id' => $companyId, 'zoho_type' => self::ORGANIZATION_LINK, 'zoho_id' => (string) $organization['id'], 'record_type' => 'company', 'record_id' => $companyId]);
        }

        $connection->forceFill([
            'organization_id'   => $organization['id'],
            'organization_name' => $organization['name'],
            'status'            => BooksConnection::ACTIVE,
            // ZS-D12: nothing dated before today is sent. The import loaded
            // the history; resending it would duplicate it.
            'starts_on'         => $connection->starts_on ?? today(),
        ])->save();

        unset($this->connections[$companyId]);

        return $connection;
    }

    /**
     * Forget the sign-in. Links to Zoho ids stay, so connecting again does
     * not create anything twice; what was still waiting is dropped.
     */
    public function disconnect(User $user, int $companyId): void
    {
        $this->assertMayManage($user, $companyId);

        if ($connection = BooksConnection::query()->where('company_id', $companyId)->first()) {
            $this->client->for($connection)->revoke();
            $connection->delete();
        }

        BooksSyncItem::query()
            ->where('company_id', $companyId)
            ->whereIn('status', [BooksSyncItem::WAITING, BooksSyncItem::FAILED])
            ->delete();

        unset($this->connections[$companyId]);
    }

    /**
     * Try again what was not sent: one row, or all of them.
     */
    public function retry(User $user, int $companyId, ?int $itemId = null): void
    {
        $this->assertMayManage($user, $companyId);

        BooksSyncItem::query()
            ->where('company_id', $companyId)
            ->where('status', BooksSyncItem::FAILED)
            ->when($itemId, fn ($query) => $query->whereKey($itemId))
            ->update(['status' => BooksSyncItem::WAITING, 'attempts' => 0, 'next_try_at' => null, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);

        if ($connection = $this->connection($companyId)) {
            $this->pusher->for($connection)->forgetLists();
        }

        $this->dispatch($companyId);
    }

    /**
     * Leave a row out for good: the clerk entered it in Zoho by hand.
     */
    public function skip(User $user, int $companyId, int $itemId): void
    {
        $this->assertMayManage($user, $companyId);

        BooksSyncItem::query()
            ->where('company_id', $companyId)
            ->where('status', BooksSyncItem::FAILED)
            ->whereKey($itemId)
            ->update(['status' => BooksSyncItem::SKIPPED, 'updated_at' => now()]);
    }

    /**
     * A model was saved or deleted somewhere: queue it if it is one of the
     * four kinds this sync sends. Called for every model, so it returns at
     * once for anything else.
     */
    public function noticed(Model $model, bool $deleted = false): void
    {
        if ($model instanceof PartialReconcile) {
            // A payment was applied to, or taken off, an invoice: its
            // applications in Zoho must follow.
            // credit_move_id and debit_move_id hold journal ITEM ids.
            $lineIds = array_filter([(int) $model->credit_move_id, (int) $model->debit_move_id]);

            if ($model->company_id && $this->connection((int) $model->company_id)?->isActive() && $lineIds !== []) {
                $moveIds = DB::table('accounts_account_move_lines')
                    ->whereIn('id', $lineIds)
                    ->where('company_id', $model->company_id)
                    ->pluck('move_id')
                    ->all();

                Payment::withoutGlobalScopes()
                    ->where('company_id', $model->company_id)
                    ->whereIn('move_id', $moveIds)
                    ->get()
                    ->each(fn (Payment $payment) => $this->noticed($payment));
            }

            return;
        }

        if ($model instanceof Payment) {
            // Money received only; vendor payments are not sent (ZS-D2).
            if ($model->payment_type !== PaymentType::RECEIVE) {
                return;
            }

            $this->queue((int) $model->company_id, BooksSyncItem::PAYMENT, (int) $model->id, $deleted ? 'delete' : 'push', (string) $model->name, $model->date);
        } elseif ($model instanceof Expense) {
            $this->queue((int) $model->company_id, BooksSyncItem::EXPENSE, (int) $model->id, $deleted ? 'delete' : 'push', (string) $model->number, $model->date);
        } elseif ($model instanceof Partner && ! $deleted && $model->company_id && $model->wasChanged('name')) {
            // Only a contact Zoho already has is worth a call.
            if ($this->isLinked((int) $model->company_id, ['contact'], (int) $model->id)) {
                $this->queue((int) $model->company_id, BooksSyncItem::CUSTOMER, (int) $model->id, 'push', (string) $model->name, null);
            }
        }
    }

    /**
     * A customer invoice was confirmed, cancelled, reset or deleted.
     */
    public function invoiceChanged(Move $move, string $action): void
    {
        if ($move->move_type !== MoveType::OUT_INVOICE || ! $move->company_id) {
            return;
        }

        $this->queue((int) $move->company_id, BooksSyncItem::INVOICE, (int) $move->id, $action, (string) $move->name, $move->invoice_date ?? $move->date);
    }

    /**
     * Put one record in the outbox. One row per record: a second change
     * before the first is sent updates the same row.
     */
    public function queue(int $companyId, string $kind, int $recordId, string $action, ?string $label, mixed $date): void
    {
        $connection = $companyId ? $this->connection($companyId) : null;

        if (! $connection?->isActive() || ! $recordId) {
            return;
        }

        // ZS-D12: a record dated before the connection is sent only when
        // Zoho already has it (the import's link), so it stays in step.
        if ($date && $connection->starts_on && Carbon::parse($date)->lt($connection->starts_on)
            && ! $this->isLinked($companyId, $this->linkTypes($kind), $recordId)) {
            return;
        }

        $now = now();

        // A query write, not a model save: the outbox is not a tenant
        // document, and it must be written in the same transaction as the
        // record so a rolled-back save leaves nothing to send.
        $updated = DB::table('sales_books_sync_items')
            ->where(['company_id' => $companyId, 'kind' => $kind, 'record_id' => $recordId])
            ->update(['action' => $action, 'status' => BooksSyncItem::WAITING, 'label' => mb_substr((string) $label, 0, 250) ?: null, 'attempts' => 0, 'reason' => null, 'next_try_at' => null, 'version' => DB::raw('version + 1'), 'updated_at' => $now]);

        if (! $updated) {
            DB::table('sales_books_sync_items')->insertOrIgnore([
                'company_id' => $companyId, 'kind' => $kind, 'record_id' => $recordId, 'action' => $action,
                'status'     => BooksSyncItem::WAITING, 'label' => mb_substr((string) $label, 0, 250) ?: null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->dispatch($companyId);
    }

    /**
     * One send job per company and request, and only once the save that
     * queued the row is committed.
     */
    public function dispatch(int $companyId): void
    {
        if (isset($this->dispatched[$companyId])) {
            return;
        }

        $this->dispatched[$companyId] = true;

        SendBooksSync::dispatch($companyId)->afterCommit();
    }

    /**
     * Send what is due for one company, for at most $stepSeconds. Returns
     * true when rows are still due (the job then queues another step).
     */
    public function sendStep(int $companyId): bool
    {
        $connection = BooksConnection::query()->where('company_id', $companyId)->first();

        if (! $connection?->isActive() || $connection->isPaused()) {
            return false;
        }

        // One sender per company: the queue delivers at least once, and two
        // senders would create the same invoice twice.
        $lock = Cache::lock('books-sync:send:'.$companyId, 120);

        if (! $lock->get()) {
            return false;
        }

        try {
            return app(CompanyContext::class)->runFor($companyId, fn (): bool => $this->sendDue($connection));
        } finally {
            $lock->release();
        }
    }

    protected function sendDue(BooksConnection $connection): bool
    {
        $deadline = microtime(true) + static::$stepSeconds;
        $pusher = $this->pusher->for($connection);
        $order = 'CASE kind '.collect(BooksSyncItem::KINDS)->map(fn (string $kind, int $index): string => "WHEN '{$kind}' THEN {$index}")->implode(' ').' ELSE 9 END';

        $due = fn () => BooksSyncItem::query()
            ->where('company_id', $connection->company_id)
            ->where('status', BooksSyncItem::WAITING)
            ->where(fn ($query) => $query->whereNull('next_try_at')->orWhere('next_try_at', '<=', now()));

        foreach ($due()->orderByRaw($order)->orderBy('id')->limit(50)->get() as $item) {
            if (microtime(true) >= $deadline) {
                return true;
            }

            try {
                $state = $pusher->send($item);

                // "none": nothing in Zoho had to change (a draft payment,
                // a record Zoho never had). Not counted as sent.
                $this->mark($item, $state === 'none'
                    ? ['status' => BooksSyncItem::SKIPPED, 'reason' => null, 'next_try_at' => null]
                    : ['status' => BooksSyncItem::SENT, 'remote_state' => $state, 'reason' => null, 'sent_at' => now(), 'next_try_at' => null]);
            } catch (BooksSyncException $exception) {
                if ($exception->kind === BooksSyncException::LIMIT) {
                    $connection->forceFill(['paused_until' => $exception->until, 'last_error' => $exception->getMessage()])->save();

                    return false;
                }

                if ($exception->kind === BooksSyncException::SIGN_IN) {
                    $connection->forceFill(['status' => BooksConnection::BROKEN, 'last_error' => $exception->getMessage()])->save();

                    return false;
                }

                $this->failed($item, $exception->getMessage(), $exception->kind === BooksSyncException::RETRY);
            } catch (Throwable $exception) {
                // Our own fault: reported for us, and the clerk reads a
                // plain sentence with no internals.
                report($exception);

                $this->failed($item, __(self::LANG.'.errors.unexpected'), false);
            }
        }

        return $due()->exists();
    }

    protected function failed(BooksSyncItem $item, string $reason, bool $retry): void
    {
        $attempts = $item->attempts + 1;
        $wait = self::RETRY_AFTER[$attempts - 1] ?? null;

        // ZS-D7: three automatic tries, then it waits for a person.
        $this->mark($item, $retry && $wait !== null
            ? ['attempts' => $attempts, 'reason' => mb_substr($reason, 0, 500), 'next_try_at' => now()->addMinutes($wait)]
            : ['attempts' => $attempts, 'reason' => mb_substr($reason, 0, 500), 'status' => BooksSyncItem::FAILED, 'next_try_at' => null]);
    }

    /**
     * A row changed again while it was being sent keeps its new "waiting":
     * the update applies only to the version that was read (queue() and
     * retry() raise the version).
     *
     * @param  array<string, mixed>  $values
     */
    protected function mark(BooksSyncItem $item, array $values): void
    {
        DB::table('sales_books_sync_items')
            ->where('id', $item->id)
            ->where('version', $item->version)
            ->update($values + ['updated_at' => now()]);
    }

    /**
     * Companies with something due now (the scheduled command).
     *
     * @return array<int, int>
     */
    public function companiesWithDueItems(): array
    {
        return BooksSyncItem::query()
            ->where('status', BooksSyncItem::WAITING)
            ->where(fn ($query) => $query->whereNull('next_try_at')->orWhere('next_try_at', '<=', now()))
            ->whereIn('company_id', BooksConnection::query()
                ->where('status', BooksConnection::ACTIVE)
                ->where(fn ($query) => $query->whereNull('paused_until')->orWhere('paused_until', '<=', now()))
                ->select('company_id'))
            ->distinct()
            ->pluck('company_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @return array{sent_today: int, waiting: int, failed: int}
     */
    public function counts(int $companyId): array
    {
        $count = fn (string $status) => BooksSyncItem::query()->where('company_id', $companyId)->where('status', $status);

        return [
            'sent_today' => $count(BooksSyncItem::SENT)->where('sent_at', '>=', today())->count(),
            'waiting'    => $count(BooksSyncItem::WAITING)->count(),
            'failed'     => $count(BooksSyncItem::FAILED)->count(),
        ];
    }

    /**
     * The line shown on a record (ZS-5): in Zoho, waiting, or not sent with
     * its reason. Null when the record's company is not connected, or when
     * the record is not one Zoho is sent (a draft, or skipped), so nothing
     * is shown rather than a status that means nothing to the reader.
     */
    public function recordStatus(int $companyId, string $kind, int $recordId, bool $withReason = false): ?string
    {
        if (! $this->connection($companyId)) {
            return null;
        }

        $lang = 'sales::filament/pages/books-sync.record';

        $item = BooksSyncItem::query()->where(['company_id' => $companyId, 'kind' => $kind, 'record_id' => $recordId])->first();

        return match ($item?->status) {
            BooksSyncItem::WAITING => __($lang.'.waiting'),
            // Zoho's own message only for whoever can act on it (the
            // connection's managers); everyone else just learns it is not there.
            BooksSyncItem::FAILED  => $withReason && filled($item->reason)
                ? __($lang.'.failed-because', ['reason' => (string) $item->reason])
                : __($lang.'.failed'),
            BooksSyncItem::SENT    => __($lang.'.sent'),
            BooksSyncItem::SKIPPED => null,
            // Imported from Zoho and not changed since: already there.
            default => $this->isLinked($companyId, $this->linkTypes($kind), $recordId) ? __($lang.'.sent') : null,
        };
    }

    /**
     * @return array<int, string>
     */
    protected function linkTypes(string $kind): array
    {
        return match ($kind) {
            BooksSyncItem::INVOICE => ['invoice'],
            BooksSyncItem::PAYMENT => ['payment', ZohoBooksPusher::PAYMENT_LINK],
            BooksSyncItem::EXPENSE => [ZohoBooksPusher::EXPENSE_LINK],
            default                => ['contact'],
        };
    }

    /**
     * @param  array<int, string>  $types
     */
    protected function isLinked(int $companyId, array $types, int $recordId): bool
    {
        return ZohoImportRecord::query()
            ->where('company_id', $companyId)
            ->whereIn('zoho_type', $types)
            ->where('record_id', $recordId)
            ->exists();
    }

    protected function assertMayManage(mixed $user, int $companyId): void
    {
        if (! $this->mayManage($user, $companyId)) {
            throw ValidationException::withMessages(['connection' => __(self::LANG.'.errors.not-allowed')]);
        }
    }
}
