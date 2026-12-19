<?php

namespace Systems365\Invoice\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Header;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Tax;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Invoice\Http\Requests\ExpenseRequest;
use Systems365\Invoice\Models\Expense;
use Systems365\Invoice\Models\ExpenseApiRequest;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\CompanyStorage;
use Throwable;

/**
 * Expenses recorded from the mobile app (2026-12-18). Every write goes
 * through ExpenseRecorder, the one writer of expenses and their entries, so
 * the app gets exactly the web form's rules: company references, rate,
 * period lock, module switch. Nothing here decides an amount or an account.
 */
#[Group('Invoice API Management')]
#[Subgroup('Expenses', 'Record money paid out from a bank or cash account')]
#[Authenticated]
class ExpenseController extends Controller
{
    public function __construct(protected ExpenseRecorder $recorder) {}

    #[Endpoint('Expense form options', 'The bank and cash journals, expense accounts, purchase taxes and currencies the person may choose for an expense in the company named by X-Company-Id. The same lists as the web form.')]
    #[Response(status: 200, description: 'Form options', content: '{"data":{"journals":[{"id":7,"name":"Bank","type":"bank"}],"accounts":[{"id":42,"code":"620000","name":"Fuel","type":"expense"}],"taxes":[{"id":3,"name":"VAT 15%","price_include":false}],"currencies":[{"id":1,"name":"GHS","symbol":"GH₵"}],"defaults":{"currency_id":1,"journal_id":7,"account_id":42},"receipt":{"types":["image/jpeg","image/png","application/pdf"],"max_kb":10240}}}')]
    #[Response(status: 403, description: 'Forbidden', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function formOptions(): JsonResponse
    {
        // The lists are only useful to someone who may record an expense;
        // they also name the company's bank accounts and chart.
        Gate::authorize('create', Expense::class);

        $company = $this->company();

        $accountOrder = [AccountType::EXPENSE_DIRECT_COST->value, AccountType::EXPENSE->value, AccountType::EXPENSE_DEPRECIATION->value];

        return response()->json(['data' => [
            'journals' => $this->recorder->journalsQuery($company->id)->get()
                ->map(fn (Journal $journal): array => [
                    'id'   => $journal->id,
                    'name' => $journal->name,
                    'type' => $journal->type?->value,
                ])->values(),
            // Cost of goods sold first, as the web form groups them (2026-12-07).
            'accounts' => $this->recorder->accountsQuery($company->id)->orderBy('code')->get()
                ->sortBy(fn (Account $account): int => (int) array_search($account->account_type->value, $accountOrder, true))
                ->map(fn (Account $account): array => [
                    'id'   => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->account_type->value,
                ])->values(),
            'taxes' => $this->recorder->taxesQuery($company->id)->orderBy('name')->get()
                ->map(fn (Tax $tax): array => [
                    'id'            => $tax->id,
                    'name'          => $tax->name,
                    'price_include' => (bool) $tax->price_include,
                ])->values(),
            'currencies' => $this->recorder->currenciesQuery($company->id)->orderBy('name')->get()
                ->map(fn (Currency $currency): array => [
                    'id'     => $currency->id,
                    'name'   => $currency->name,
                    'symbol' => $currency->symbol,
                ])->values(),
            // The starting values of the web Expenses form (ExpenseForm
            // defaults): the company currency, the last used paid-from
            // journal else the first allowed, the last used account.
            'defaults' => [
                'currency_id' => $company->currency_id,
                'journal_id'  => $this->recorder->defaultJournalId($company->id),
                'account_id'  => $this->recorder->lastUsedAccountId($company->id),
            ],
            'receipt'             => [
                'types'  => ['image/jpeg', 'image/png', 'application/pdf'],
                'max_kb' => ExpenseRecorder::RECEIPT_MAX_KB,
            ],
        ]]);
    }

    #[Endpoint('Record an expense', 'Record money paid out from a bank or cash journal, with an optional receipt, as multipart/form-data. It is posted at once, exactly as on the Expenses screen. Send an Idempotency-Key so a retry never books the money twice.')]
    #[Header('Idempotency-Key', 'A unique key per expense, chosen by the client (at most 255 characters). The same key with the same body returns the first expense (200); with a different body it answers 409.')]
    #[Response(status: 201, description: 'Expense recorded', content: '{"data":{"id":12,"number":"EXP-260012","date":"2026-12-18","amount":350,"amount_tax":0,"amount_total":350,"currency_id":1,"paid_from_journal_id":7,"account_id":42,"tax_id":null,"vendor_id":null,"reference":"Receipt 4471","note":null,"has_receipt":true,"move_id":88}}')]
    #[Response(status: 200, description: 'Same Idempotency-Key and body: the expense recorded the first time')]
    #[Response(status: 409, description: 'Idempotency-Key reused with a different body', content: '{"message": "This Idempotency-Key was already used for a different expense."}')]
    #[Response(status: 422, description: 'Validation error')]
    #[Response(status: 403, description: 'Forbidden', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function store(ExpenseRequest $request): JsonResponse
    {
        // ExpenseRecorder checks the module and every reference but not who
        // may record: the policy is asked here, as the Expenses screen does.
        Gate::authorize('create', Expense::class);

        $company = $this->company();
        $key = $this->idempotencyKey($request);

        $data = [
            'date'               => $request->validated('date'),
            'amount'             => $request->validated('amount'),
            'currency_id'        => $request->validated('currency_id'),
            'journal_id'         => $request->validated('paid_from_journal_id'),
            'expense_account_id' => $request->validated('account_id'),
            'tax_id'             => $request->validated('tax_id'),
            'partner_id'         => $request->validated('vendor_id'),
            'reference'          => $request->validated('reference'),
            'note'               => $request->validated('note'),
        ];

        $receipt = $request->file('receipt');

        if ($key === null) {
            return $this->expenseResponse($this->record($data, $receipt, $company->id), 201);
        }

        $hash = $this->requestHash($data, $receipt);

        $storedPath = null;

        try {
            return DB::transaction(function () use ($company, $key, $hash, $data, $receipt, &$storedPath): JsonResponse {
                // Claim the key first. A concurrent request with the same key
                // waits here until the first commits, then finds it taken; a
                // failed first attempt rolls the claim back, so a retry can
                // still record the expense. Never check-then-insert.
                $claimed = ExpenseApiRequest::query()->insertOrIgnore([
                    'company_id'      => $company->id,
                    'user_id'         => Auth::id(),
                    'idempotency_key' => $key,
                    'request_hash'    => $hash,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                if ($claimed === 0) {
                    return $this->replay($company->id, $key, $hash);
                }

                $expense = $this->record($data, $receipt, $company->id, $storedPath);

                ExpenseApiRequest::query()
                    ->where('company_id', $company->id)
                    ->where('idempotency_key', $key)
                    ->update(['expense_id' => $expense->id, 'updated_at' => now()]);

                return $this->expenseResponse($expense, 201);
            });
        } catch (Throwable $exception) {
            // The expense rolled back: do not leave its receipt behind.
            if ($storedPath !== null) {
                CompanyStorage::run($company->id, fn () => Storage::disk('public')->delete($storedPath));
            }

            throw $exception;
        }
    }

    /**
     * Store the receipt only through ExpenseRecorder::storeReceipt(): type
     * read from the content, our own random name, the company's own folder.
     *
     * @param  array<string, mixed>  $data
     */
    protected function record(array $data, ?UploadedFile $receipt, int $companyId, ?string &$storedPath = null): Expense
    {
        if ($receipt !== null) {
            $storedPath = $this->recorder->storeReceipt($receipt, $companyId);
            $data['receipt_path'] = $storedPath;
            $data['receipt_name'] = $receipt->getClientOriginalName();
        }

        $expense = $this->recorder->create($data, $companyId);

        return Expense::withoutGlobalScopes()->whereKey($expense->getKey())->firstOrFail();
    }

    /**
     * The key was used before in this company. Same body: hand back what was
     * recorded the first time. Another body: refuse, never record a second
     * expense under a key the client already spent.
     */
    protected function replay(int $companyId, string $key, string $hash): JsonResponse
    {
        $previous = ExpenseApiRequest::query()
            ->where('company_id', $companyId)
            ->where('idempotency_key', $key)
            ->firstOrFail();

        abort_unless(hash_equals($previous->request_hash, $hash), 409, __('invoices::api.expenses.idempotency-conflict'));

        $expense = $previous->expense_id
            ? Expense::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($previous->expense_id)->first()
            : null;

        // The first expense was deleted since: the key is spent, and
        // recording it again would book money the person removed.
        abort_if($expense === null, 409, __('invoices::api.expenses.idempotency-conflict'));

        return $this->expenseResponse($expense, 200);
    }

    /**
     * Fingerprint of what the request asks for, including who asks and the
     * receipt's bytes, so a reused key with any other content is told apart.
     *
     * @param  array<string, mixed>  $data
     */
    protected function requestHash(array $data, ?UploadedFile $receipt): string
    {
        $normalised = array_map(fn ($value) => $value === null ? null : (string) $value, $data);
        $normalised['amount'] = number_format((float) $data['amount'], 4, '.', '');
        $normalised['user_id'] = (string) Auth::id();
        $normalised['receipt'] = $receipt ? hash_file('sha256', $receipt->getRealPath()) : null;

        ksort($normalised);

        return hash('sha256', json_encode($normalised, JSON_THROW_ON_ERROR));
    }

    protected function idempotencyKey(Request $request): ?string
    {
        $key = $request->header('Idempotency-Key');

        if ($key === null || trim($key) === '') {
            return null;
        }

        abort_if(mb_strlen($key) > 255, 422, __('invoices::api.expenses.idempotency-key-too-long'));

        return $key;
    }

    protected function company(): Company
    {
        $company = app(CompanyContext::class)->currentCompany();

        abort_unless($company !== null, 404);

        return $company;
    }

    protected function expenseResponse(Expense $expense, int $status): JsonResponse
    {
        return response()->json(['data' => [
            'id'                   => $expense->id,
            'number'               => $expense->number,
            'date'                 => $expense->date?->toDateString(),
            'amount'               => (float) $expense->amount,
            'amount_tax'           => (float) $expense->amount_tax,
            'amount_total'         => (float) $expense->amount_total,
            'currency_id'          => $expense->currency_id,
            'paid_from_journal_id' => $expense->journal_id,
            'account_id'           => $expense->expense_account_id,
            'tax_id'               => $expense->tax_id,
            'vendor_id'            => $expense->partner_id,
            'reference'            => $expense->reference,
            'note'                 => $expense->note,
            'has_receipt'          => filled($expense->receipt_path),
            'move_id'              => $expense->move_id,
        ]], $status);
    }
}
