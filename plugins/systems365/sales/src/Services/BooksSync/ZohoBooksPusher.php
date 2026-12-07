<?php

namespace Systems365\Sale\Services\BooksSync;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\Tax;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Models\BooksConnection;
use Systems365\Sale\Models\BooksSyncItem;
use Systems365\Sale\Models\ZohoImportRecord;
use Systems365\Sale\Services\ZohoImport\ZohoImporter;
use Systems365\Support\Models\Company;

/**
 * Turns one DEKA record into the Zoho Books calls that mirror it.
 *
 * What it does is decided from the record as it is now, not from what
 * happened when the row was queued: a posted invoice is created or
 * updated, one that is no longer posted is voided, one that is gone is
 * deleted. So a row delivered twice, or several changes collapsed into
 * one row, always end at the record's present state.
 *
 * Every read is past the scopes and filtered by the connection's company:
 * the sender has nobody signed in, and it must never send another
 * company's record (a row id is not proof of ownership).
 *
 * Links between a DEKA record and its Zoho id live in
 * `sales_zoho_import_records`, the table the one-time import fills, so a
 * record the import brought in is updated, never created again (ZS-D11).
 */
class ZohoBooksPusher
{
    /**
     * Link types this sync writes itself. The import's own "payment" key
     * is "paymentId:invoiceId" and its "expense" is a journal entry, so
     * both get a type of their own here.
     */
    public const PAYMENT_LINK = 'sync_payment';

    public const EXPENSE_LINK = 'sync_expense';

    protected BooksConnection $connection;

    protected ZohoBooksClient $api;

    protected int $companyId;

    public function __construct(protected ZohoBooksClient $client) {}

    public function for(BooksConnection $connection): static
    {
        $pusher = clone $this;
        $pusher->connection = $connection;
        $pusher->companyId = (int) $connection->company_id;
        $pusher->api = $this->client->for($connection);

        return $pusher;
    }

    /**
     * Send one outbox row. Returns the state the record now has in Zoho
     * ("sent", "void", "deleted" or "none" when there was nothing to do).
     */
    public function send(BooksSyncItem $item): string
    {
        return match ($item->kind) {
            BooksSyncItem::CUSTOMER => $this->customer($item),
            BooksSyncItem::INVOICE  => $this->invoice($item),
            BooksSyncItem::PAYMENT  => $this->payment($item),
            BooksSyncItem::EXPENSE  => $this->expense($item),
            default                 => 'none',
        };
    }

    protected function customer(BooksSyncItem $item): string
    {
        $partner = $this->partner($item->record_id);
        $zohoId = $this->linked('contact', $item->record_id);

        // Only a contact Zoho already knows is updated here; a new one is
        // created with its first invoice.
        if (! $partner || $partner->trashed() || ! $zohoId) {
            return 'none';
        }

        $this->api->put('contacts/'.$zohoId, ['contact_name' => (string) $partner->name]);

        return 'sent';
    }

    protected function invoice(BooksSyncItem $item): string
    {
        $move = Move::withoutGlobalScopes()->where('company_id', $this->companyId)->find($item->record_id);
        $zohoId = $this->linked('invoice', $item->record_id);

        if (! $move) {
            if ($zohoId) {
                $this->api->delete('invoices/'.$zohoId);
                $this->forget('invoice', $item->record_id);
            }

            return $zohoId ? 'deleted' : 'none';
        }

        if ($move->move_type !== MoveType::OUT_INVOICE) {
            return 'none';
        }

        if ($move->state !== MoveState::POSTED) {
            // Cancelled or back to draft: Zoho keeps the number, voided.
            if (! $zohoId || $item->remote_state === 'void') {
                return $zohoId ? 'void' : 'none';
            }

            $this->api->post('invoices/'.$zohoId.'/status/void');

            return 'void';
        }

        $this->assertCompanyCurrency((int) $move->currency_id);

        $lines = MoveLine::withoutGlobalScopes()
            ->where('move_id', $move->id)
            ->where('display_type', DisplayType::PRODUCT)
            ->orderBy('sort')
            ->orderBy('id')
            ->with('taxes')
            ->get();

        $payload = [
            'customer_id'      => $this->contact((int) $move->partner_id, 'customer'),
            'invoice_number'   => (string) $move->name,
            'date'             => $this->day($move->invoice_date ?? $move->date),
            'due_date'         => $this->day($move->invoice_date_due ?? $move->invoice_date ?? $move->date),
            'reference_number' => mb_substr((string) $move->reference, 0, 100),
            // Net prices, tax on top: the same tax amount whether the DEKA
            // tax is included in the price or not.
            'is_inclusive_tax' => false,
            'line_items'       => $lines->map(fn (MoveLine $line): array => $this->invoiceLine($line))->all(),
        ];

        // A send that reached Zoho but whose answer was lost: find the
        // invoice by its number instead of creating it twice.
        $zohoId ??= $this->adopt('invoices', 'invoice_number', (string) $move->name, 'invoice_id');

        $query = ['ignore_auto_number_generation' => 'true'];

        if ($zohoId) {
            if ($item->remote_state === 'void') {
                $this->api->post('invoices/'.$zohoId.'/status/draft');
            }

            $answer = $this->api->put('invoices/'.$zohoId, $payload, $query);
        } else {
            $answer = $this->api->post('invoices', $payload, $query);
            $zohoId = (string) ($answer['invoice']['invoice_id'] ?? '');

            if ($zohoId === '') {
                throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
            }
        }

        $this->remember('invoice', $zohoId, $move->getMorphClass(), (int) $move->id);

        // Zoho rounds each line; DEKA may round the document. The total the
        // customer owes must be the same in both.
        $difference = round((float) $move->amount_total - (float) ($answer['invoice']['total'] ?? $move->amount_total), 2);

        // More than rounding (a discount Zoho did not get, another tax
        // base): never reported as sent with a different total.
        if (abs($difference) > 1) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.total', ['deka' => number_format((float) $move->amount_total, 2), 'zoho' => number_format((float) $answer['invoice']['total'], 2)]));
        }

        if (abs($difference) >= 0.01) {
            $answer = $this->api->put('invoices/'.$zohoId, $payload + [
                'adjustment'             => $difference,
                'adjustment_description' => 'Rounding',
            ], $query);
        }

        if (in_array($answer['invoice']['status'] ?? 'draft', ['draft', ''], true)) {
            $this->api->post('invoices/'.$zohoId.'/status/sent');
        }

        return 'sent';
    }

    /**
     * @return array<string, mixed>
     */
    protected function invoiceLine(MoveLine $line): array
    {
        $quantity = (float) $line->quantity ?: 1.0;
        [$name, $description] = array_pad(explode("\n", trim((string) $line->name), 2), 2, '');

        return array_filter([
            'name'        => mb_substr($name !== '' ? $name : '-', 0, 200),
            'description' => mb_substr(trim($description), 0, 2000),
            'quantity'    => $quantity,
            'rate'        => round((float) $line->price_subtotal / $quantity, 6),
            'tax_id'      => $this->tax($line->taxes->all()),
        ], fn (mixed $value): bool => $value !== null && $value !== '');
    }

    protected function payment(BooksSyncItem $item): string
    {
        $payment = Payment::withoutGlobalScopes()->where('company_id', $this->companyId)->find($item->record_id);
        // One the import brought in: its key is "paymentId:invoiceId".
        $imported = $this->linked('payment', $item->record_id);
        $zohoId = $this->linked(self::PAYMENT_LINK, $item->record_id) ?? ($imported ? explode(':', $imported)[0] : null);

        // The import made one DEKA payment per invoice a Zoho payment
        // settled. When several share one Zoho payment, changing or
        // deleting it from one of them would wipe the others' share.
        if ($imported && ZohoImportRecord::query()->where('company_id', $this->companyId)->where('zoho_type', 'payment')->where('zoho_id', 'like', explode(':', $imported)[0].':%')->count() > 1) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.shared-payment'));
        }

        $posted = $payment && in_array($payment->state, [PaymentStatus::IN_PROCESS, PaymentStatus::PAID], true);

        if (! $posted) {
            if ($zohoId) {
                $this->api->delete('customerpayments/'.$zohoId);
                $this->forget(self::PAYMENT_LINK, $item->record_id);
                $this->forget('payment', $item->record_id);
            }

            return $zohoId ? 'deleted' : 'none';
        }

        if ($payment->payment_type !== PaymentType::RECEIVE || $payment->partner_type !== 'customer' || ! $payment->partner_id) {
            return 'none';
        }

        $this->assertCompanyCurrency((int) $payment->currency_id);

        $journal = Journal::withoutGlobalScopes()->where('company_id', $this->companyId)->find($payment->journal_id);

        $payload = [
            'customer_id'      => $this->contact((int) $payment->partner_id, 'customer'),
            'payment_mode'     => $journal?->type === JournalType::CASH ? 'Cash' : 'Bank Transfer',
            'amount'           => round((float) $payment->amount, 2),
            'date'             => $this->day($payment->date),
            'reference_number' => mb_substr((string) $payment->name, 0, 100),
            'description'      => mb_substr((string) $payment->memo, 0, 500),
            'account_id'       => $this->moneyAccount($journal),
            'invoices'         => $this->applications($payment),
        ];

        $zohoId ??= $this->adopt('customerpayments', 'reference_number', (string) $payment->name, 'payment_id');

        if ($zohoId) {
            $this->api->put('customerpayments/'.$zohoId, $payload);
        } else {
            $zohoId = (string) ($this->api->post('customerpayments', $payload)['payment']['payment_id'] ?? '');

            if ($zohoId === '') {
                throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
            }
        }

        if (! $this->linked('payment', $item->record_id)) {
            $this->remember(self::PAYMENT_LINK, $zohoId, $payment->getMorphClass(), (int) $payment->id);
        }

        return 'sent';
    }

    /**
     * Which invoices the payment settles, and for how much, read from the
     * books (the reconciliation), never from a request. What is not applied
     * stays in Zoho as the customer's unused credit, as in DEKA.
     *
     * @return array<int, array{invoice_id: string, amount_applied: float}>
     */
    protected function applications(Payment $payment): array
    {
        if (! $payment->move_id) {
            return [];
        }

        // A reconcile joins two journal ITEMS (credit_move_id and
        // debit_move_id are line ids, whatever their names say): the
        // payment's receivable line and the invoice's.
        $applied = DB::table('accounts_partial_reconciles as partial')
            ->join('accounts_account_move_lines as credit_line', 'credit_line.id', '=', 'partial.credit_move_id')
            ->join('accounts_account_move_lines as debit_line', 'debit_line.id', '=', 'partial.debit_move_id')
            ->where('credit_line.move_id', $payment->move_id)
            ->where('credit_line.company_id', $this->companyId)
            ->where('debit_line.company_id', $this->companyId)
            ->groupBy('debit_line.move_id')
            ->selectRaw('debit_line.move_id as move_id, SUM(partial.amount) as amount')
            ->pluck('amount', 'move_id');

        $rows = [];

        foreach ($applied as $moveId => $amount) {
            $invoice = Move::withoutGlobalScopes()->where('company_id', $this->companyId)->find($moveId);

            if (! $invoice || $invoice->move_type !== MoveType::OUT_INVOICE) {
                continue;
            }

            $zohoId = $this->linked('invoice', (int) $invoice->id);

            if (! $zohoId) {
                $waiting = BooksSyncItem::query()
                    ->where('company_id', $this->companyId)
                    ->where('kind', BooksSyncItem::INVOICE)
                    ->where('record_id', $invoice->id)
                    ->where('status', BooksSyncItem::WAITING)
                    ->exists();

                if ($waiting) {
                    throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.invoice-waiting', ['number' => $invoice->name]));
                }

                $zohoId = $this->adopt('invoices', 'invoice_number', (string) $invoice->name, 'invoice_id');

                if (! $zohoId) {
                    throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.invoice-missing', ['number' => $invoice->name]));
                }

                $this->remember('invoice', $zohoId, $invoice->getMorphClass(), (int) $invoice->id);
            }

            $rows[] = ['invoice_id' => $zohoId, 'amount_applied' => round((float) $amount, 2)];
        }

        return $rows;
    }

    protected function expense(BooksSyncItem $item): string
    {
        $expense = Expense::withoutGlobalScopes()->where('company_id', $this->companyId)->find($item->record_id);
        $zohoId = $this->linked(self::EXPENSE_LINK, $item->record_id);

        $posted = $expense
            && ! $expense->trashed()
            && $expense->move_id
            && Move::withoutGlobalScopes()->where('company_id', $this->companyId)->whereKey($expense->move_id)->where('state', MoveState::POSTED)->exists();

        if (! $posted) {
            if ($zohoId) {
                $this->api->delete('expenses/'.$zohoId);
                $this->forget(self::EXPENSE_LINK, $item->record_id);
            }

            return $zohoId ? 'deleted' : 'none';
        }

        $this->assertCompanyCurrency((int) $expense->currency_id);

        $tax = $expense->tax_id ? Tax::withoutGlobalScopes()->where('company_id', $this->companyId)->find($expense->tax_id) : null;
        $journal = Journal::withoutGlobalScopes()->where('company_id', $this->companyId)->find($expense->journal_id);

        $payload = array_filter([
            'account_id'              => $this->account((int) $expense->expense_account_id),
            'paid_through_account_id' => $this->moneyAccount($journal),
            'date'                    => $this->day($expense->date),
            'amount'                  => round((float) $expense->amount, 2),
            'reference_number'        => mb_substr((string) $expense->number, 0, 100),
            'description'             => mb_substr(trim($expense->reference.' '.$expense->note), 0, 500),
            'vendor_id'               => $expense->partner_id ? $this->contact((int) $expense->partner_id, 'vendor') : null,
            'tax_id'                  => $tax ? $this->tax([$tax]) : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        if ($tax) {
            // The one rule the expense itself was posted with.
            $payload['is_inclusive_tax'] = app(ExpenseRecorder::class)->includesTax($expense->amount_includes_tax, $tax);
        }

        $zohoId ??= $this->adopt('expenses', 'reference_number', (string) $expense->number, 'expense_id');

        if ($zohoId) {
            $this->api->put('expenses/'.$zohoId, $payload);
        } else {
            $zohoId = (string) ($this->api->post('expenses', $payload)['expense']['expense_id'] ?? '');

            if ($zohoId === '') {
                throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
            }
        }

        $this->remember(self::EXPENSE_LINK, $zohoId, $expense->getMorphClass(), (int) $expense->id);

        return 'sent';
    }

    /**
     * The Zoho contact of a DEKA contact: linked, else the one with exactly
     * that name, else a new one.
     */
    protected function contact(int $partnerId, string $type): string
    {
        if ($zohoId = $this->linked('contact', $partnerId)) {
            return $zohoId;
        }

        $partner = $this->partner($partnerId);

        if (! $partner || blank($partner->name)) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.contact'));
        }

        $name = trim((string) $partner->name);
        $zohoId = $this->adopt('contacts', 'contact_name', $name, 'contact_id');

        if (! $zohoId) {
            $person = array_filter([
                'first_name'         => mb_substr($name, 0, 100),
                'email'              => filter_var($partner->email, FILTER_VALIDATE_EMAIL) ?: null,
                'phone'              => mb_substr((string) ($partner->phone ?: $partner->mobile), 0, 50) ?: null,
                'is_primary_contact' => true,
            ]);

            $zohoId = (string) ($this->api->post('contacts', array_filter([
                'contact_name'    => mb_substr($name, 0, 200),
                'contact_type'    => $type,
                'contact_persons' => isset($person['email']) || isset($person['phone']) ? [$person] : null,
            ]))['contact']['contact_id'] ?? '');

            if ($zohoId === '') {
                throw BooksSyncException::retry(__('sales::filament/pages/books-sync.errors.unavailable'));
            }
        }

        $this->remember('contact', $zohoId, $partner->getMorphClass(), $partnerId);

        return $zohoId;
    }

    /**
     * The Zoho tax of a line's taxes. Linked by the import, else the Zoho
     * tax with exactly the same name. Never guessed from the percentage
     * (ZS-D14): two taxes can share a rate and post to different accounts.
     *
     * @param  array<int, Tax>  $taxes
     */
    protected function tax(array $taxes): ?string
    {
        if ($taxes === []) {
            return null;
        }

        if (count($taxes) > 1) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.several-taxes'));
        }

        $tax = $taxes[0];

        // The import's tax key is "[purchase:]<zoho tax id>:inclusive|exclusive".
        if ($key = $this->linked('tax', (int) $tax->id)) {
            $parts = explode(':', $key);

            return $parts[0] === 'purchase' ? $parts[1] : $parts[0];
        }

        return $this->byName('settings/taxes', 'taxes', 'tax_name', 'tax_id', (string) $tax->name)
            ?? throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.tax', ['name' => $tax->name]));
    }

    protected function account(int $accountId): string
    {
        if ($zohoId = $this->linked('account', $accountId)) {
            return $zohoId;
        }

        // Only an account of this company's chart: its name is matched
        // against this company's Zoho.
        $account = DB::table('accounts_account_companies')->where(['account_id' => $accountId, 'company_id' => $this->companyId])->exists()
            ? Account::withoutGlobalScopes()->find($accountId)
            : null;

        // A Zoho account the import mapped onto an account the company
        // already had leaves no link row; the approved mapping kept on the
        // initial load names it by code (as for bank accounts below).
        if ($account) {
            $mapped = collect(ZohoImporter::initialLoad($this->companyId)?->mapping['accounts'] ?? [])
                ->filter(fn (array $entry): bool => ($entry['action'] ?? null) === 'map' && (string) ($entry['code'] ?? '') === (string) $account->code)
                ->keys();

            if ($mapped->count() === 1) {
                return (string) $mapped->first();
            }
        }

        return $this->byName('chartofaccounts', 'chartofaccounts', 'account_name', 'account_id', (string) $account?->name)
            ?? throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.account', ['name' => (string) $account?->name]));
    }

    /**
     * The Zoho bank or cash account of a DEKA bank or cash journal.
     */
    protected function moneyAccount(?Journal $journal): string
    {
        if (! $journal) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.account', ['name' => '?']));
        }

        if ($zohoId = $this->linked('journal', (int) $journal->id)) {
            return $zohoId;
        }

        if ($journal->default_account_id && ($zohoId = $this->linked('account', (int) $journal->default_account_id))) {
            return $zohoId;
        }

        // A Zoho bank account the import mapped onto a journal the company
        // already had leaves no link row: the approved mapping kept on the
        // initial load is where that choice was made.
        $mapped = collect(ZohoImporter::initialLoad($this->companyId)?->mapping['bank_accounts'] ?? [])
            ->filter(fn (array $entry): bool => ($entry['action'] ?? null) === 'map' && (string) ($entry['journal_code'] ?? '') === (string) $journal->code)
            ->keys();

        if ($mapped->count() === 1) {
            return (string) $mapped->first();
        }

        return $this->byName('bankaccounts', 'bankaccounts', 'account_name', 'account_id', (string) $journal->name)
            ?? throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.account', ['name' => $journal->name]));
    }

    /**
     * A Zoho list (taxes, accounts) matched by exact name. The list is kept
     * for six hours: it rarely changes and every call counts against the
     * daily limit.
     */
    /**
     * Read Zoho's lists again on the next match (a person just fixed a
     * name in Zoho and pressed Retry).
     */
    public function forgetLists(): void
    {
        foreach (['taxes', 'chartofaccounts', 'bankaccounts'] as $key) {
            Cache::forget('books-sync:'.$this->connection->id.':'.$this->connection->organization_id.':'.$key);
        }
    }

    protected function byName(string $path, string $key, string $nameField, string $idField, string $name): ?string
    {
        $name = mb_strtolower(trim($name));

        if ($name === '') {
            return null;
        }

        $rows = Cache::remember(
            'books-sync:'.$this->connection->id.':'.$this->connection->organization_id.':'.$key,
            now()->addHours(6),
            function () use ($path, $key, $idField, $nameField): array {
                $rows = [];

                // Zoho lists come in pages; ten pages of 200 is far more
                // than any chart or tax list.
                for ($page = 1; $page <= 10; $page++) {
                    $answer = $this->api->get($path, ['page' => $page, 'per_page' => 200]);

                    foreach ($answer[$key] ?? [] as $row) {
                        $rows[] = ['id' => (string) ($row[$idField] ?? ''), 'name' => mb_strtolower(trim((string) ($row[$nameField] ?? '')))];
                    }

                    if (! ($answer['page_context']['has_more_page'] ?? false)) {
                        break;
                    }
                }

                return $rows;
            },
        );

        $matches = array_values(array_filter($rows, fn (array $row): bool => $row['name'] === $name && $row['id'] !== ''));

        return count($matches) === 1 ? $matches[0]['id'] : null;
    }

    /**
     * A record already in Zoho under the same number or name, exactly one.
     */
    protected function adopt(string $path, string $field, string $value, string $idField): ?string
    {
        if (trim($value) === '') {
            return null;
        }

        $rows = collect($this->api->get($path, [$field => $value])[$path] ?? [])
            ->filter(fn (array $row): bool => mb_strtolower(trim((string) ($row[$field] ?? ''))) === mb_strtolower(trim($value)))
            ->values();

        return $rows->count() === 1 ? (string) $rows[0][$idField] : null;
    }

    /**
     * Another currency needs Zoho's own rate handling, which this first
     * version does not send: refused in plain words instead of booked 1:1.
     */
    protected function assertCompanyCurrency(int $currencyId): void
    {
        $companyCurrency = (int) Company::withoutGlobalScopes()->whereKey($this->companyId)->value('currency_id');

        if ($currencyId !== $companyCurrency) {
            throw BooksSyncException::person(__('sales::filament/pages/books-sync.errors.currency'));
        }
    }

    protected function partner(int $id): ?Partner
    {
        // A contact is the company's own or shared (no company).
        return Partner::withoutGlobalScopes()
            ->where(fn ($query) => $query->where('company_id', $this->companyId)->orWhereNull('company_id'))
            ->find($id);
    }

    protected function day(mixed $date): string
    {
        return $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : (string) $date;
    }

    protected function linked(string $type, int $recordId): ?string
    {
        return ZohoImportRecord::query()
            ->where('company_id', $this->companyId)
            ->where('zoho_type', $type)
            ->where('record_id', $recordId)
            ->orderBy('id')
            ->value('zoho_id');
    }

    protected function remember(string $type, string $zohoId, string $recordType, int $recordId): void
    {
        ZohoImportRecord::query()->firstOrCreate(
            ['company_id' => $this->companyId, 'zoho_type' => $type, 'zoho_id' => $zohoId],
            ['record_type' => $recordType, 'record_id' => $recordId],
        );
    }

    protected function forget(string $type, int $recordId): void
    {
        ZohoImportRecord::query()
            ->where('company_id', $this->companyId)
            ->where('zoho_type', $type)
            ->where('record_id', $recordId)
            ->delete();
    }
}
