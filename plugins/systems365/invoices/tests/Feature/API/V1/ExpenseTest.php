<?php

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * `POST invoices/expenses` and `GET invoices/expenses/form-options` for the
 * mobile app (2026-12-18). Everything goes through ExpenseRecorder, the
 * Expenses screen's own writer; the API adds only the create permission and
 * an Idempotency-Key, so a phone that resends never books money twice.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    Storage::fake('public');

    AccountHelper::actingAsAdmin();

    $this->company = AccountHelper::company();
    $this->bank = AccountHelper::bankJournal();
    $this->expenseAccount = AccountHelper::account('expense');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function apiExpense(array $overrides = []): array
{
    return array_merge([
        'date'                 => now()->toDateString(),
        'amount'               => 350,
        'currency_id'          => test()->company->currency_id,
        'paid_from_journal_id' => test()->bank->id,
        'account_id'           => test()->expenseAccount->id,
        'reference'            => 'Receipt 4471',
    ], $overrides);
}

function actingAsExpenseClerk(array $permissions = ['create_invoice_expense']): void
{
    CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
}

function postExpense(array $body, ?string $key = null): TestResponse
{
    $headers = ['X-Company-Id' => (string) test()->company->id, 'Accept' => 'application/json'];

    if ($key !== null) {
        $headers['Idempotency-Key'] = $key;
    }

    return test()->withHeaders($headers)->post(route('admin.api.v1.invoices.expenses.store'), $body);
}

it('records an expense with its receipt and posts it in the journal it was paid from', function (): void {
    actingAsExpenseClerk();

    $response = postExpense(apiExpense(['receipt' => UploadedFile::fake()->image('receipt.png')]), 'phone-1')
        ->assertCreated()
        ->assertJsonPath('data.amount', 350)
        ->assertJsonPath('data.paid_from_journal_id', $this->bank->id)
        ->assertJsonPath('data.account_id', $this->expenseAccount->id)
        ->assertJsonPath('data.has_receipt', true);

    $expense = Expense::withoutGlobalScopes()->findOrFail($response->json('data.id'));
    $move = Move::withoutGlobalScopes()->findOrFail($expense->move_id);

    expect($expense->company_id)->toBe($this->company->id)
        ->and($move->state)->toBe(MoveState::POSTED)
        ->and($move->journal_id)->toBe($this->bank->id)
        ->and(Storage::disk('public')->exists($expense->receipt_path))->toBeTrue();
});

it('returns the first expense when the same Idempotency-Key and body are sent again', function (): void {
    actingAsExpenseClerk();

    $first = postExpense(apiExpense(), 'phone-2')->assertCreated();

    postExpense(apiExpense(), 'phone-2')
        ->assertOk()
        ->assertJsonPath('data.id', $first->json('data.id'))
        ->assertJsonPath('data.number', $first->json('data.number'));

    expect(Expense::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(1);
});

it('refuses an Idempotency-Key reused with a different body and records nothing more', function (): void {
    actingAsExpenseClerk();

    postExpense(apiExpense(), 'phone-3')->assertCreated();

    postExpense(apiExpense(['amount' => 351]), 'phone-3')->assertStatus(409);

    expect(Expense::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(1);
});

it('stores nothing on a refusal, so the same key with a corrected body records it', function (): void {
    actingAsExpenseClerk();

    $script = UploadedFile::fake()->createWithContent('receipt.png', '<?php echo "x";');

    postExpense(apiExpense(['receipt' => $script]), 'phone-4')->assertUnprocessable();

    expect(Expense::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(0)
        ->and(DB::table('support_api_idempotency_keys')->where('idempotency_key', 'phone-4')->exists())->toBeFalse();

    postExpense(apiExpense(), 'phone-4')->assertCreated();

    expect(Expense::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(1);
});

it('reads a key another request already stored as that request\'s result, never writing twice', function (): void {
    actingAsExpenseClerk();

    $first = postExpense(apiExpense(), 'phone-10')->assertCreated();

    // What a concurrent twin finds once the first commits: the claim row is
    // there, so its insert is ignored and it answers with the stored expense.
    // Run in a savepoint: PostgreSQL aborts the test's own transaction on
    // the refused insert otherwise.
    expect(fn () => DB::transaction(fn () => DB::table('support_api_idempotency_keys')->insert([
        'company_id'      => $this->company->id,
        'scope'           => 'expense',
        'idempotency_key' => 'phone-10',
        'request_hash'    => str_repeat('0', 64),
        'created_at'      => now(),
        'updated_at'      => now(),
    ])))->toThrow(UniqueConstraintViolationException::class);

    postExpense(apiExpense(), 'phone-10')
        ->assertOk()
        ->assertJsonPath('data.id', $first->json('data.id'));

    expect(Expense::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(1);
});

it('keeps one key per company, so another company may use the same key', function (): void {
    actingAsExpenseClerk();

    postExpense(apiExpense(), 'shared-key')->assertCreated();

    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());

    DB::table('support_api_idempotency_keys')->insert([
        'company_id'      => $other->id,
        'scope'           => 'expense',
        'idempotency_key' => 'shared-key',
        'request_hash'    => str_repeat('0', 64),
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    expect(DB::table('support_api_idempotency_keys')->where('idempotency_key', 'shared-key')->count())->toBe(2);
});

it('refuses a bank journal of another company', function (): void {
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    $theirs = Journal::factory()->bank()->create(['company_id' => $other->id, 'default_account_id' => $this->bank->default_account_id]);

    actingAsExpenseClerk();

    postExpense(apiExpense(['paid_from_journal_id' => $theirs->id]), 'phone-5')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('journal_id');

    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses someone who may not create expenses', function (): void {
    actingAsExpenseClerk(['view_any_invoice_expense']);

    postExpense(apiExpense(), 'phone-6')->assertForbidden();

    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses a read-only token', function (): void {
    actingAsExpenseClerk();
    Sanctum::actingAs(auth()->user(), ['read']);

    postExpense(apiExpense(), 'phone-7')->assertForbidden();

    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses once the company no longer has the Invoices module', function (): void {
    actingAsExpenseClerk();

    DB::table('company_plugin')
        ->where('company_id', $this->company->id)
        ->where('plugin_id', Plugin::query()->where('name', 'invoices')->value('id'))
        ->delete();
    PluginAccess::flush();

    postExpense(apiExpense(), 'phone-8')->assertForbidden();

    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('offers only the company\'s own journals, expense accounts and purchase taxes', function (): void {
    $tax = AccountHelper::taxWithAccounts(15, AmountType::PERCENT, TypeTaxUse::PURCHASE, TaxIncludeOverride::DEFAULT);
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    $theirs = Journal::factory()->bank()->create(['company_id' => $other->id, 'default_account_id' => $this->bank->default_account_id]);
    $sales = Journal::factory()->create(['company_id' => $this->company->id, 'type' => JournalType::SALE]);

    actingAsExpenseClerk();

    $response = $this->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->getJson(route('admin.api.v1.invoices.expenses.form-options'))
        ->assertOk()
        ->assertJsonPath('data.defaults.currency_id', $this->company->currency_id)
        ->assertJsonPath('data.defaults.account_id', null)
        ->assertJsonPath('data.receipt.max_kb', 10240);

    $journalIds = collect($response->json('data.journals'))->pluck('id');

    // No expense yet: the form starts on the first journal it lists.
    expect($response->json('data.defaults.journal_id'))->toBe($journalIds->first())
        ->and($journalIds)->toContain($this->bank->id)
        ->not->toContain($theirs->id)
        ->not->toContain($sales->id)
        ->and(collect($response->json('data.accounts'))->pluck('id'))->toContain($this->expenseAccount->id)
        ->and(collect($response->json('data.taxes'))->pluck('id'))->toContain($tax->id)
        ->and(collect($response->json('data.currencies'))->pluck('id'))->toContain($this->company->currency_id);
});

it('shows the form options only to someone who may create expenses', function (): void {
    actingAsExpenseClerk(['view_any_invoice_expense']);

    $this->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->getJson(route('admin.api.v1.invoices.expenses.form-options'))
        ->assertForbidden();
});

it('starts the form on the journal and account of the company\'s last expense', function (): void {
    $cash = Journal::factory()->create(['company_id' => $this->company->id, 'type' => JournalType::CASH, 'default_account_id' => $this->bank->default_account_id]);

    actingAsExpenseClerk();

    postExpense(apiExpense(['paid_from_journal_id' => $cash->id]), 'phone-9')->assertCreated();

    $this->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->getJson(route('admin.api.v1.invoices.expenses.form-options'))
        ->assertOk()
        ->assertJsonPath('data.defaults.journal_id', $cash->id)
        ->assertJsonPath('data.defaults.account_id', $this->expenseAccount->id);
});
