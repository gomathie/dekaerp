<?php

namespace Systems365\Account\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use finfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Facades\Tax as TaxFacade;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner;
use Systems365\Account\Models\Tax;
use Systems365\Partner\Enums\AccountType as PartnerAccountType;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Support\CompanyStorage;

/**
 * The Expenses service (plan #10 Z1/Z2, user 2026-11-26). Every expense is
 * written here, and only here, together with its journal entry:
 *
 *  - Save posts one balanced entry in the chosen bank or cash journal:
 *    expense account debited (net), tax account debited (if any), the
 *    journal's money account credited (paid out). ExpenseEntry builds it.
 *  - Editing rewrites that entry; deleting resets it to draft and cancels
 *    it, DEKA's own way of undoing a posted entry, with a reason. The lock
 *    date is enforced by Move's own hooks (PeriodLock), so a closed month
 *    refuses both, and the whole change rolls back.
 *
 * Every reference is checked against the expense's company here, not only
 * in the form: the super-admin Gate::before skips policies, and a Livewire
 * payload can carry any id. A journal, account, tax, vendor or currency of
 * another company is refused, whoever is acting.
 */
class ExpenseRecorder
{
    public const SEQUENCE = 'accounts.expense';

    /** The Expenses screen lives in the Invoices module (Vendors cluster). */
    public const MODULE = 'invoices';

    /** Folder of receipt files, inside the company's own storage prefix. */
    public const RECEIPT_DIRECTORY = 'accounts/expenses';

    public const MAX_AMOUNT = 999999999;

    /** Receipt types accepted, by content type, with the extension stored. */
    public const RECEIPT_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'image/heic'      => 'heic',
    ];

    public const RECEIPT_MAX_KB = 10240;

    public function __construct(protected ExpenseEntry $entry) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $companyId): Expense
    {
        $company = $this->company($companyId);

        return DB::transaction(function () use ($data, $company): Expense {
            $resolved = $this->resolve($data, $company);

            $expense = new Expense;
            $expense->forceFill([
                'company_id' => $company->id,
                'creator_id' => Auth::id(),
                'number'     => $this->nextNumber($company->id, $resolved['date']),
            ]);
            $this->apply($expense, $resolved, $data);
            $expense->save();

            $move = $this->entry->post(
                companyId: $company->id,
                currencyId: $resolved['currency']->id,
                journalId: $resolved['journal']->id,
                date: $resolved['date'],
                lines: $this->lines($expense, $resolved),
                paidFromAccountId: (int) $resolved['journal']->default_account_id,
                paidFromLabel: $this->paidFromLabel($expense, $resolved),
                partnerId: $resolved['partner']?->id,
                reference: $expense->number,
                narration: $this->narration($expense),
                creatorId: Auth::id(),
                expense: $expense,
            );

            $expense->forceFill(['move_id' => $move->id])->save();

            return $expense->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Expense $expense, array $data, ?string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $data, $reason): Expense {
            $expense = $this->lockedExpense($expense);
            $company = $this->company((int) $expense->company_id);

            // User decision, 2026-11-26: a note or receipt change touches
            // nothing in the books, so it needs no reason and no re-posting
            // (and works in a locked month). Everything else does both.
            if (! $this->changesTheBooks($expense, $data)) {
                return $this->updateDescription($expense, $data);
            }

            $this->assertReason($reason);

            $resolved = $this->resolve($data, $company);

            // The row first, so the entry it owns sees the new journal when
            // it is saved (Move::isExpenseEntryInItsJournal()).
            $this->apply($expense, $resolved, $data);
            $expense->save();

            $move = $this->entry->rewrite(
                move: $this->ownMove($expense),
                expense: $expense,
                reason: (string) $reason,
                currencyId: $resolved['currency']->id,
                journalId: $resolved['journal']->id,
                date: $resolved['date'],
                lines: $this->lines($expense, $resolved),
                paidFromAccountId: (int) $resolved['journal']->default_account_id,
                paidFromLabel: $this->paidFromLabel($expense, $resolved),
                partnerId: $resolved['partner']?->id,
                reference: $expense->number,
                narration: $this->narration($expense),
                creatorId: Auth::id(),
            );

            $expense->forceFill(['move_id' => $move->id])->save();

            return $expense->refresh();
        });
    }

    /**
     * Whether saving these fields would change what the books say. Only the
     * note and the receipt are outside the books. The reference counts as
     * in: it is part of the entry's line labels. One rule for the service
     * and for the form, which asks a reason only when this is true.
     *
     * @param  array<string, mixed>  $data
     */
    public function changesTheBooks(Expense $expense, array $data): bool
    {
        $id = fn (mixed $value): ?int => filled($value) ? (int) $value : null;
        $text = fn (mixed $value): ?string => filled($value) ? trim((string) $value) : null;
        $date = fn (mixed $value): ?string => filled($value)
            ? substr($value instanceof DateTimeInterface ? $value->format('Y-m-d') : (string) $value, 0, 10)
            : null;

        $stored = [
            'date'                => $date($expense->date),
            'amount'              => round((float) $expense->amount, 4),
            'currency_id'         => $id($expense->currency_id),
            'expense_account_id'  => $id($expense->expense_account_id),
            'journal_id'          => $id($expense->journal_id),
            'tax_id'              => $id($expense->tax_id),
            'partner_id'          => $id($expense->partner_id),
            'reference'           => $text($expense->reference),
            'amount_includes_tax' => $expense->tax_id ? $this->includesTax($expense->amount_includes_tax, Tax::withoutGlobalScopes()->find($expense->tax_id)) : null,
        ];

        $taxId = $id($data['tax_id'] ?? null);
        $tax = $taxId ? Tax::withoutGlobalScopes()->find($taxId) : null;

        $sent = [
            'date'                => $date($data['date'] ?? null),
            'amount'              => is_numeric($data['amount'] ?? null) ? round((float) $data['amount'], 4) : null,
            'currency_id'         => $id($data['currency_id'] ?? $expense->currency_id),
            'expense_account_id'  => $id($data['expense_account_id'] ?? null),
            'journal_id'          => $id($data['journal_id'] ?? null),
            'tax_id'              => $taxId,
            'partner_id'          => $id($data['partner_id'] ?? null),
            'reference'           => $text($data['reference'] ?? null),
            'amount_includes_tax' => $tax ? $this->includesTax($data['amount_includes_tax'] ?? null, $tax) : null,
        ];

        return $stored !== $sent;
    }

    /**
     * A note or receipt change: the row, and the entry's narration, which is
     * not a ledger field, so PeriodLock lets it through in a locked month.
     *
     * @param  array<string, mixed>  $data
     */
    protected function updateDescription(Expense $expense, array $data): Expense
    {
        $errors = [];

        if (! static::isReceiptPath($data['receipt_path'] ?? null)) {
            $errors['receipt_path'] = __('accounts::expenses.errors.receipt');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $expense->forceFill([
            'note'         => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
            'receipt_path' => filled($data['receipt_path'] ?? null) ? (string) $data['receipt_path'] : null,
            'receipt_name' => filled($data['receipt_path'] ?? null) && filled($data['receipt_name'] ?? null)
                ? mb_substr(basename((string) $data['receipt_name']), 0, 255)
                : null,
        ])->save();

        if ($expense->move_id) {
            $move = $this->ownMove($expense);
            $move->narration = $this->narration($expense);
            $move->save();
        }

        return $expense->refresh();
    }

    /**
     * Whether the amount typed includes the tax (user decision B,
     * 2026-11-26): the form's switch when it was set, else the tax's own
     * setting, which is also what the switch starts at. Expenses saved
     * before the switch existed have null and keep the tax's own setting.
     */
    public function includesTax(mixed $switch, ?Tax $tax): bool
    {
        if ($switch !== null && $switch !== '') {
            return filter_var($switch, FILTER_VALIDATE_BOOLEAN);
        }

        return (bool) $tax?->price_include;
    }

    /**
     * Deleting reverses the books by DEKA's own undo: the posted entry is
     * reset to draft with the reason (A2b), then cancelled, so it leaves the
     * ledger and the bank balance, and the history says why. The expense row
     * is soft-deleted and keeps its link to the cancelled entry.
     */
    public function delete(Expense $expense, ?string $reason): void
    {
        $this->assertReason($reason);

        DB::transaction(function () use ($expense, $reason): void {
            $expense = $this->lockedExpense($expense);
            $this->company((int) $expense->company_id);

            if ($expense->move_id) {
                $move = $this->ownMove($expense);

                if ($move->state === MoveState::POSTED) {
                    $move = AccountFacade::resetToDraftMove($move, (string) $reason);
                }

                if ($move->state !== MoveState::CANCEL) {
                    AccountFacade::cancelMove($move);
                }
            }

            $expense->delete();
        });
    }

    /**
     * Net, tax and paid-out amounts for an amount and an optional tax, in
     * the expense currency. The tax's own setting decides: a tax included
     * in the price is taken out of the amount typed (the amount is what was
     * paid); a tax excluded from it is added on top. Amounts come from
     * DEKA's tax engine (TaxFacade::computeAll), never a second formula.
     *
     * @return array{net: float, tax: float, total: float, taxes: list<array{tax_id: int, name: string, amount: float, account_id: ?int, tax_repartition_line_id: ?int}>}
     */
    public function split(float $amount, ?Tax $tax, Currency $currency, ?bool $includesTax = null): array
    {
        $amount = $currency->round($amount);

        if (! $tax) {
            return ['net' => $amount, 'tax' => 0.0, 'total' => $amount, 'taxes' => []];
        }

        $includes = $includesTax ?? (bool) $tax->price_include;

        // The switch is passed to the engine itself (forced included, or
        // forced excluded), so the tax amounts come from the one engine
        // whichever way the tax is set up.
        $computed = TaxFacade::computeAll(
            collect([$tax]),
            $amount,
            $currency,
            handlePriceInclude: $includes,
            forcePriceInclude: $includes,
        );

        $taxes = array_map(fn (array $row): array => [
            'tax_id'                  => (int) $row['id'],
            'name'                    => (string) $row['name'],
            'amount'                  => $currency->round((float) $row['amount']),
            'account_id'              => $row['account_id'] ? (int) $row['account_id'] : null,
            'tax_repartition_line_id' => $row['tax_repartition_line_id'] ? (int) $row['tax_repartition_line_id'] : null,
        ], $computed['taxes']);

        $taxTotal = $currency->round(array_sum(array_column($taxes, 'amount')));

        // Rounded from the parts, so net + tax is exactly what left the
        // account and the entry balances to the cent.
        return $includes
            ? ['net' => $currency->round($amount - $taxTotal), 'tax' => $taxTotal, 'total' => $amount, 'taxes' => $taxes]
            : ['net' => $amount, 'tax' => $taxTotal, 'total' => $currency->round($amount + $taxTotal), 'taxes' => $taxes];
    }

    /**
     * The bank and cash journals an expense may be paid from: the company's
     * own, with a money account to credit. The form lists these and the
     * service accepts nothing else (one rule for both).
     */
    public function journalsQuery(int $companyId): Builder
    {
        return Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('type', [JournalType::BANK, JournalType::CASH])
            ->whereNotNull('default_account_id')
            ->orderBy('sort')
            ->orderBy('name');
    }

    /** Expense-type accounts of the company's chart, not deprecated. */
    public function accountsQuery(int $companyId): Builder
    {
        return Account::withoutGlobalScopes()
            ->whereIn('account_type', Account::expenseTypes())
            ->where('deprecated', false)
            ->where(owned_by_company($companyId));
    }

    /** The company's own active purchase taxes. */
    public function taxesQuery(int $companyId): Builder
    {
        return Tax::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type_tax_use', TypeTaxUse::PURCHASE)
            ->where('is_active', true);
    }

    /**
     * Vendors the expense may name: the company's own contacts and shared
     * ones (company_id null), as CompanyScope shows them. Soft deletes stay.
     */
    public function partnersQuery(int $companyId): Builder
    {
        return Partner::withoutGlobalScope(CompanyScope::class)
            ->where(fn (Builder $query) => $query->where('company_id', $companyId)->orWhereNull('company_id'));
    }

    /** Currencies the company may use on a document (CR-6), active only. */
    public function currenciesQuery(int $companyId): Builder
    {
        return Currency::query()->active()->permittedFor($companyId);
    }

    /** The journal of the company's latest expense, offered first when the list is long. */
    public function lastUsedJournalId(int $companyId): ?int
    {
        $journalId = Expense::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->latest('id')
            ->value('journal_id');

        return $journalId && $this->journalsQuery($companyId)->whereKey($journalId)->exists() ? (int) $journalId : null;
    }

    /**
     * The paid-from journal a new expense starts on: the company's last used
     * one, else the first allowed. One rule for the Expenses form and the
     * mobile app's form options (U102, 2026-11-26).
     */
    public function defaultJournalId(int $companyId): ?int
    {
        $first = $this->journalsQuery($companyId)->value('id');

        return $this->lastUsedJournalId($companyId) ?? ($first === null ? null : (int) $first);
    }

    /** The account of the company's latest expense, suggested first. */
    public function lastUsedAccountId(int $companyId): ?int
    {
        $accountId = Expense::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->latest('id')
            ->value('expense_account_id');

        return $accountId && $this->accountsQuery($companyId)->whereKey($accountId)->exists() ? (int) $accountId : null;
    }

    /**
     * A vendor typed in the form that does not exist yet, stamped with the
     * expense's company (per-company contacts, 2026-10-29).
     */
    public function createVendor(string $name, ?int $companyId): Partner
    {
        $company = $this->company($companyId);

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 255) {
            throw ValidationException::withMessages(['partner_id' => __('accounts::expenses.errors.vendor-name')]);
        }

        $partner = new Partner;
        $partner->forceFill([
            'name'          => $name,
            'account_type'  => PartnerAccountType::COMPANY,
            'company_id'    => $company->id,
            'creator_id'    => Auth::id(),
            'supplier_rank' => 1,
        ])->save();

        return $partner;
    }

    /**
     * The receipt must be a file stored by the form, in the company's own
     * receipt folder (the tenant disk adds the company prefix). A path typed
     * into a tampered payload, pointing anywhere else, is refused.
     */
    public static function isReceiptPath(?string $path): bool
    {
        if (blank($path)) {
            return true;
        }

        $extensions = implode('|', array_unique(array_values(self::RECEIPT_TYPES)));

        // One file directly in the receipt folder, with one of our own
        // extensions: never a sub-path, a traversal, or a script name.
        return preg_match('#^'.preg_quote(self::RECEIPT_DIRECTORY, '#').'/[A-Za-z0-9]{20,64}\.('.$extensions.')$#', $path) === 1;
    }

    /**
     * Store an uploaded receipt in the expense company's own folder.
     *
     * The type is read from the file's content, not from its name or the
     * browser's claim, and the stored name and extension are ours: a test
     * run showed the upload's MIME rule alone let a `.php` file through, and
     * a script on the public disk could be served or executed. Anything
     * that is not a photo or PDF of at most RECEIPT_MAX_KB is refused.
     */
    public function storeReceipt(UploadedFile $file, ?int $companyId): string
    {
        $company = $this->company($companyId);

        $content = $file->get();
        $mime = is_string($content) ? (new finfo(FILEINFO_MIME_TYPE))->buffer($content) : false;

        if (! is_string($content)
            || strlen($content) > self::RECEIPT_MAX_KB * 1024
            || ! is_string($mime)
            || ! array_key_exists($mime, self::RECEIPT_TYPES)) {
            throw ValidationException::withMessages(['receipt_path' => __('accounts::expenses.errors.receipt')]);
        }

        $path = CompanyStorage::run(
            $company->id,
            fn (): string|false => $file->storeAs(self::RECEIPT_DIRECTORY, Str::random(40).'.'.self::RECEIPT_TYPES[$mime], 'public'),
        );

        if (! is_string($path) || ! static::isReceiptPath($path)) {
            throw ValidationException::withMessages(['receipt_path' => __('accounts::expenses.errors.receipt')]);
        }

        return $path;
    }

    protected function company(?int $companyId): Company
    {
        // The Invoices module switch, checked for the expense's company on
        // every write: hiding the menu alone would leave the service open.
        PluginEntitlement::assertForCompany(self::MODULE, $companyId);

        return Company::query()->whereKey($companyId)->firstOrFail();
    }

    /**
     * Re-read under the company scope and lock it: an id from a payload that
     * belongs to another company is simply not found.
     */
    protected function lockedExpense(Expense $expense): Expense
    {
        return Expense::query()->whereKey($expense->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * The expense's own entry, read past the ownership scope: the expense
     * row names it, and whoever may change the expense may change its entry.
     */
    protected function ownMove(Expense $expense): Move
    {
        $move = Move::withoutGlobalScopes()->whereKey($expense->move_id)->firstOrFail();

        return $move->forExpense($expense);
    }

    protected function assertReason(?string $reason): void
    {
        // A2b: undoing a confirmed entry needs a reason. Checked before any
        // write, so a blank reason changes nothing.
        if (trim((string) $reason) === '') {
            throw ValidationException::withMessages(['reason' => __('accounts::expenses.errors.reason-required')]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{date: string, amount: float, currency: Currency, rate: float, journal: Journal, account: Account, tax: ?Tax, partner: ?Partner, split: array}
     */
    protected function resolve(array $data, Company $company): array
    {
        $errors = [];

        $date = $data['date'] ?? null;
        $date = filled($date) ? substr((string) ($date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date), 0, 10) : null;

        if (! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! strtotime($date)) {
            $errors['date'] = __('accounts::expenses.errors.date');
        }

        $amount = is_numeric($data['amount'] ?? null) ? (float) $data['amount'] : null;

        if ($amount === null || $amount <= 0 || $amount > self::MAX_AMOUNT) {
            $errors['amount'] = __('accounts::expenses.errors.amount');
        }

        $journal = $this->journalsQuery($company->id)->whereKey($data['journal_id'] ?? 0)->first();

        if (! $journal) {
            $errors['journal_id'] = __('accounts::expenses.errors.journal');
        }

        $account = $this->accountsQuery($company->id)->whereKey($data['expense_account_id'] ?? 0)->first();

        if (! $account) {
            $errors['expense_account_id'] = __('accounts::expenses.errors.account');
        }

        $tax = null;

        if (filled($data['tax_id'] ?? null)) {
            $tax = $this->taxesQuery($company->id)->whereKey($data['tax_id'])->first();

            if (! $tax) {
                $errors['tax_id'] = __('accounts::expenses.errors.tax');
            }
        }

        $partner = null;

        if (filled($data['partner_id'] ?? null)) {
            $partner = $this->partnersQuery($company->id)->whereKey($data['partner_id'])->first();

            if (! $partner) {
                $errors['partner_id'] = __('accounts::expenses.errors.vendor');
            }
        }

        $currency = $this->currenciesQuery($company->id)->whereKey($data['currency_id'] ?? $company->currency_id)->first();

        if (! $currency) {
            $errors['currency_id'] = __('accounts::expenses.errors.currency');
        }

        if (! static::isReceiptPath($data['receipt_path'] ?? null)) {
            $errors['receipt_path'] = __('accounts::expenses.errors.receipt');
        }

        if (mb_strlen((string) ($data['reference'] ?? '')) > 255) {
            $errors['reference'] = __('accounts::expenses.errors.reference');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $companyCurrency = $company->currency;

        // The day's rate, by the rule invoices use (Move::computeInvoiceCurrencyRate():
        // company currency to document currency on the document date). A
        // currency with no rate is refused: posting it at 1:1 would book a
        // foreign amount as if it were the company's own.
        $rate = 1.0;

        if ($currency->id !== $companyCurrency->id) {
            if (! $currency->canConvertTo($companyCurrency, $company, $date)) {
                throw ValidationException::withMessages(['currency_id' => __('accounts::expenses.errors.no-rate', ['currency' => $currency->name])]);
            }

            $rate = (float) $currency->getConversionRate($companyCurrency, $currency, $company, $date);
        }

        $includesTax = $tax ? $this->includesTax($data['amount_includes_tax'] ?? null, $tax) : null;

        return [
            'date'             => $date,
            'amount'           => $amount,
            'currency'         => $currency,
            'company_currency' => $companyCurrency,
            'rate'             => $rate,
            'journal'          => $journal,
            'account'          => $account,
            'tax'              => $tax,
            'partner'          => $partner,
            'includes_tax'     => $includesTax,
            'split'            => $this->split($amount, $tax, $currency, $includesTax),
        ];
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @param  array<string, mixed>  $data
     */
    protected function apply(Expense $expense, array $resolved, array $data): void
    {
        $split = $resolved['split'];

        $expense->forceFill([
            'date'                 => $resolved['date'],
            'currency_id'          => $resolved['currency']->id,
            'amount'               => $resolved['amount'],
            'currency_rate'        => $resolved['rate'],
            'amount_total'         => $split['total'],
            'amount_tax'           => $split['tax'],
            'amount_total_company' => $this->lineAmounts($resolved)['total'],
            'expense_account_id'   => $resolved['account']->id,
            'journal_id'           => $resolved['journal']->id,
            'partner_id'           => $resolved['partner']?->id,
            'tax_id'               => $resolved['tax']?->id,
            // Stored as chosen, so a later change to the tax's own setting
            // does not change what this expense meant.
            'amount_includes_tax'  => $resolved['includes_tax'],
            'reference'            => filled($data['reference'] ?? null) ? trim((string) $data['reference']) : null,
            'note'                 => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
            'receipt_path'         => filled($data['receipt_path'] ?? null) ? (string) $data['receipt_path'] : null,
            'receipt_name'         => filled($data['receipt_path'] ?? null) && filled($data['receipt_name'] ?? null)
                ? mb_substr(basename((string) $data['receipt_name']), 0, 255)
                : null,
        ]);
    }

    /**
     * Company-currency amounts of each line, rounded per line; the paid-out
     * credit is their sum, so the entry balances in the company currency.
     *
     * @param  array<string, mixed>  $resolved
     * @return array{net: float, taxes: list<float>, total: float}
     */
    protected function lineAmounts(array $resolved): array
    {
        $companyCurrency = $resolved['company_currency'];
        $round = fn (float $value): float => $companyCurrency->round($resolved['rate'] > 0 ? $value / $resolved['rate'] : $value);

        $net = $round($resolved['split']['net']);
        $taxes = array_map(fn (array $tax): float => $round($tax['amount']), $resolved['split']['taxes']);

        return ['net' => $net, 'taxes' => $taxes, 'total' => $companyCurrency->round($net + array_sum($taxes))];
    }

    /**
     * @param  array<string, mixed>  $resolved
     * @return list<array<string, mixed>>
     */
    protected function lines(Expense $expense, array $resolved): array
    {
        $amounts = $this->lineAmounts($resolved);
        $label = $this->lineLabel($expense, $resolved['account']);

        $lines = [[
            'account_id'      => $resolved['account']->id,
            'amount'          => $amounts['net'],
            'amount_currency' => $resolved['split']['net'],
            'name'            => $label,
        ]];

        foreach ($resolved['split']['taxes'] as $index => $tax) {
            if ($tax['amount'] == 0.0) {
                continue;
            }

            $lines[] = [
                // A repartition line with no account means the tax is not
                // recoverable: it is part of the cost, as on a bill.
                'account_id'              => $tax['account_id'] ?? $resolved['account']->id,
                'amount'                  => $amounts['taxes'][$index],
                'amount_currency'         => $tax['amount'],
                'name'                    => $tax['name'],
                'tax_line_id'             => $tax['tax_id'],
                'tax_repartition_line_id' => $tax['tax_repartition_line_id'],
                'tax_base_amount'         => $amounts['net'],
            ];
        }

        return $lines;
    }

    protected function lineLabel(Expense $expense, Account $account): string
    {
        return mb_substr(implode(' - ', array_filter([$expense->number, $expense->reference ?: $account->name])), 0, 255);
    }

    /**
     * @param  array<string, mixed>  $resolved
     */
    protected function paidFromLabel(Expense $expense, array $resolved): string
    {
        return mb_substr(implode(' - ', array_filter([$expense->number, $resolved['journal']->name])), 0, 255);
    }

    /**
     * Escaped, as the import does: the entry's narration is shown on
     * accounting screens that print it as HTML.
     */
    protected function narration(Expense $expense): ?string
    {
        return filled($expense->note) ? e($expense->note) : null;
    }

    protected function nextNumber(int $companyId, string $date): string
    {
        $defaults = [
            'name' => 'Expense',
            // EXP-260001 (owner, 2026-12-07); EXP/2026/00001 until then.
            ...SequenceService::modernFormat('EXP'),
        ];

        // Ensure first: next() alone falls back to, and creates, a counter
        // shared by every company (AGENTS.md, SequenceService).
        SequenceService::ensure(self::SEQUENCE, $companyId, $defaults);

        return SequenceService::next(self::SEQUENCE, $companyId, $defaults, CarbonImmutable::parse($date));
    }
}
