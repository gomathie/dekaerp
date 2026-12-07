<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Forms\Components\Select;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Invoice\Filament\Clusters\Vendors;
use Systems365\Invoice\Filament\Clusters\Vendors\Actions\RecordCostAction;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource\Pages\ListBills;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages\CreateExpense;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages\EditExpense;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages\ListExpenses;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Pages\ViewExpense;
use Systems365\Invoice\Filament\Widgets\InvoiceHeadlineWidget;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\Invoice\Models\Expense;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * The Expenses screen (plan #10 Z1, mockup approved 2026-11-26): beside
 * Bills, behind its own Shield permissions, and every save goes through
 * ExpenseRecorder.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $this->company = AccountHelper::company();
    $this->bank = AccountHelper::bankJournal();
    $this->expenseAccount = AccountHelper::account('expense');
});

function expensePermissions(): array
{
    return [
        'view_any_invoice_expense',
        'view_invoice_expense',
        'create_invoice_expense',
        'update_invoice_expense',
        'delete_invoice_expense',
    ];
}

function screenExpense(array $overrides = []): Expense
{
    $expense = app(ExpenseRecorder::class)->create(array_merge([
        'date'               => now()->toDateString(),
        'amount'             => 84.50,
        'currency_id'        => test()->company->currency_id,
        'expense_account_id' => test()->expenseAccount->id,
        'journal_id'         => test()->bank->id,
        'reference'          => 'Printer paper',
    ], $overrides), test()->company->id);

    return Expense::query()->findOrFail($expense->id);
}

it('generates the expense permissions the policy checks', function () {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($generated)->toContain(...expensePermissions())
        ->and($generated)->not->toContain('delete_any_invoice_expense');
});

it('sits in the vendors cluster beside bills', function () {
    expect(ExpenseResource::getCluster())->toBe(Vendors::class);
});

it('forbids the expenses list without permission', function () {
    FilamentHelper::actingAs([]);

    Livewire::test(ListExpenses::class)->assertForbidden();
});

it('lists expenses with every column labelled for the phone cards', function () {
    FilamentHelper::actingAs(expensePermissions());

    $expense = screenExpense();

    Livewire::test(ListExpenses::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$expense])
        ->assertCanRenderTableColumn('date')
        ->assertCanRenderTableColumn('expenseAccount.name')
        ->assertCanRenderTableColumn('journal.name')
        ->assertCanRenderTableColumn('amount_total')
        ->assertSee($expense->number)
        ->assertSee('data-label="Expense account"', escape: false)
        ->assertSee('data-label="Paid from"', escape: false);
});

it('creates and posts an expense from the form', function () {
    FilamentHelper::actingAs(expensePermissions());

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'date'               => now()->toDateString(),
            'amount'             => 120,
            'currency_id'        => $this->company->currency_id,
            'expense_account_id' => $this->expenseAccount->id,
            'journal_id'         => $this->bank->id,
            'reference'          => 'Internet',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $expense = Expense::query()->where('reference', 'Internet')->firstOrFail();
    $move = Move::withoutGlobalScopes()->findOrFail($expense->move_id);

    expect($move->state)->toBe(MoveState::POSTED)
        ->and($move->journal_id)->toBe($this->bank->id)
        ->and((float) $expense->amount_total)->toBe(120.0);
});

it('marks the field the service refuses, such as another company\'s journal', function () {
    FilamentHelper::actingAs(expensePermissions());

    $general = AccountHelper::generalJournal();

    Livewire::test(CreateExpense::class)
        ->fillForm([
            'date'               => now()->toDateString(),
            'amount'             => 10,
            'currency_id'        => $this->company->currency_id,
            'expense_account_id' => $this->expenseAccount->id,
            'journal_id'         => $general->id,
        ])
        ->call('create')
        ->assertHasFormErrors(['journal_id']);

    expect(Expense::query()->count())->toBe(0);
});

it('asks a reason before an edit rewrites the entry', function () {
    FilamentHelper::actingAs(expensePermissions());

    $expense = screenExpense();

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])
        ->fillForm(['amount' => 90])
        ->call('save')
        ->assertHasFormErrors(['reason' => 'required']);

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])
        ->fillForm(['amount' => 90, 'reason' => 'Typed the wrong amount'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect((float) $expense->refresh()->amount)->toBe(90.0);
});

it('cancels the entry when deleted with a reason', function () {
    FilamentHelper::actingAs(expensePermissions());

    $expense = screenExpense();

    Livewire::test(ViewExpense::class, ['record' => $expense->getKey()])
        ->callAction('deleteExpense', ['reason' => 'Recorded twice']);

    expect(Move::withoutGlobalScopes()->findOrFail($expense->move_id)->state)->toBe(MoveState::CANCEL)
        ->and(Expense::query()->find($expense->getKey()))->toBeNull();
});

it('hides edit and delete from a user who may only view', function () {
    FilamentHelper::actingAs(['view_any_invoice_expense', 'view_invoice_expense']);

    $expense = screenExpense();

    Livewire::test(ViewExpense::class, ['record' => $expense->getKey()])
        ->assertOk()
        ->assertActionHidden('deleteExpense');

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])->assertForbidden();
});

/**
 * A script or an oversize file is never stored: the upload layer drops it
 * before the form state (checked in a probe run, 2026-11-26), and the
 * service's content check (ExpenseRecorderTest) is the second guard. So
 * the assertion is on what reaches the disk and the row, not on a message.
 */
it('stores a photo receipt and never a script or an oversize file', function () {
    Storage::fake('public');
    FilamentHelper::actingAs(expensePermissions());

    $data = [
        'date'               => now()->toDateString(),
        'amount'             => 40,
        'currency_id'        => $this->company->currency_id,
        'expense_account_id' => $this->expenseAccount->id,
        'journal_id'         => $this->bank->id,
    ];

    Livewire::test(CreateExpense::class)
        ->fillForm([...$data, 'reference' => 'Script', 'receipt_path' => UploadedFile::fake()->create('script.php', 10, 'application/x-php')])
        ->call('create');

    Livewire::test(CreateExpense::class)
        // A real PDF header, so only its size is wrong.
        ->fillForm([...$data, 'reference' => 'Huge', 'receipt_path' => UploadedFile::fake()->createWithContent('huge.pdf', "%PDF-1.4\n".str_repeat('0', 11 * 1024 * 1024))])
        ->call('create');

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(Expense::query()->whereNotNull('receipt_path')->count())->toBe(0);

    Livewire::test(CreateExpense::class)
        ->fillForm([...$data, 'reference' => 'With receipt', 'receipt_path' => UploadedFile::fake()->image('receipt.jpg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $expense = Expense::query()->where('reference', 'With receipt')->firstOrFail();

    expect($expense->receipt_path)->toStartWith(ExpenseRecorder::RECEIPT_DIRECTORY.'/')
        ->and($expense->receipt_name)->toBe('receipt.jpg');

    Storage::disk('public')->assertExists($expense->receipt_path);
});

it('saves a note-only change without asking a reason', function () {
    FilamentHelper::actingAs(expensePermissions());

    $expense = screenExpense();

    Livewire::test(EditExpense::class, ['record' => $expense->getKey()])
        ->fillForm(['note' => 'Paper for the front office'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($expense->refresh()->note)->toBe('Paper for the front office');
});

it('uses a searchable paid-from list, last account first, once there are more than five', function () {
    FilamentHelper::actingAs(expensePermissions());

    $usual = screenExpense();

    foreach (range(1, 5) as $ignored) {
        AccountHelper::bankJournal();
    }

    expect(Journal::query()->where('company_id', $this->company->id)->count())->toBeGreaterThan(5)
        ->and(app(ExpenseRecorder::class)->lastUsedJournalId($this->company->id))->toBe($usual->journal_id);

    $page = Livewire::test(CreateExpense::class)->instance();
    $paidFrom = collect($page->form->getFlatFields())
        ->first(fn ($field): bool => $field->getName() === 'journal_id' && $field->isVisible());

    expect($paidFrom)->toBeInstanceOf(Select::class)
        ->and($paidFrom->isSearchable())->toBeTrue()
        ->and(array_key_first($paidFrom->getOptions()))->toBe($usual->journal_id);
});

it('opens the receipt from the expenses list', function () {
    Storage::fake('public');
    FilamentHelper::actingAs(expensePermissions());

    $path = 'accounts/expenses/receipt.jpg';
    Storage::disk('public')->put($path, 'jpeg');

    $expense = screenExpense();
    $expense->forceFill([
        'receipt_path' => $path,
        'receipt_name' => 'receipt.jpg',
    ])->save();

    Livewire::test(ListExpenses::class)
        ->assertSee(CompanyStorage::url((int) $expense->company_id, $path), false);
});

it('names expenses and supplier bills apart in the menu and on their lists', function () {
    // Both sit in the same vendor menu (user, 2026-11-30): one is money
    // already paid, the other is owed and paid later. Renamed on purpose
    // 2026-12-02 (user, TRACE365 and HiTrace): "Supplier bills" read as
    // anything a supplier sends, so "Bills to pay" says it is owed. The
    // other is plain "Expenses" (user, same day: Zoho's word; its hint says
    // the money is already spent).
    expect(ExpenseResource::getNavigationLabel())->toBe('Expenses')
        ->and(BillResource::getNavigationLabel())->toBe('Bills to pay')
        ->and(ExpenseResource::getPluralModelLabel())->toBe('Expenses');

    expect((new ListExpenses)->getSubheading())->toBe(__(ExpenseResource::LANG.'.navigation.hint'))
        ->and((new ListBills)->getSubheading())
        ->toBe(__('invoices::filament/clusters/vendors/resources/bill.navigation.hint'));
});

/**
 * "Record a cost" (user, 2026-12-02, TRACE365 and HiTrace): two questions
 * pick the form. Goods for stock or anything not yet paid is a bill; a
 * service or running cost already paid is an expense.
 */
it('sends goods for stock and unpaid costs to a bill, and paid running costs to an expense', function () {
    FilamentHelper::actingAs(expensePermissions());

    $bill = BillResource::getUrl('create');
    $expense = ExpenseResource::getUrl('create');

    expect(RecordCostAction::destination('stock', null))->toBe($bill)
        ->and(RecordCostAction::destination('stock', 'yes'))->toBe($bill)
        ->and(RecordCostAction::destination('service', 'no'))->toBe($bill)
        ->and(RecordCostAction::destination('service', 'yes'))->toBe($expense);
});

it('opens the expense form for a paid electricity bill from the record a cost button', function () {
    FilamentHelper::actingAs([...expensePermissions(), 'view_any_invoice_bill', 'create_invoice_bill']);

    Livewire::test(ListExpenses::class)
        ->assertActionVisible('recordCost')
        ->callAction('recordCost', ['kind' => 'service', 'paid' => 'yes'])
        ->assertRedirect(ExpenseResource::getUrl('create'));
});

it('offers record a cost only to someone who may make both a bill and an expense', function () {
    FilamentHelper::actingAs(expensePermissions());

    Livewire::test(ListExpenses::class)->assertActionHidden('recordCost');
});

/**
 * User, 2026-12-07 (HiTrace, as Zoho Books): the account list is grouped by
 * kind, cost of goods sold first. In one flat list those accounts were lost
 * among rent and fuel.
 */
it('groups the expense account list, cost of goods sold first', function () {
    FilamentHelper::actingAs(expensePermissions());

    $costOfSales = Account::factory()->expense()->create([
        'account_type' => AccountType::EXPENSE_DIRECT_COST,
        'currency_id'  => AccountHelper::currency()->id,
    ]);

    $page = Livewire::test(CreateExpense::class)->instance();
    $options = collect($page->form->getFlatFields())
        ->first(fn ($field): bool => $field->getName() === 'expense_account_id')
        ->getOptions();

    expect(array_key_first($options))->toBe(AccountType::EXPENSE_DIRECT_COST->getLabel())
        ->and($options[AccountType::EXPENSE_DIRECT_COST->getLabel()])->toHaveKey($costOfSales->id)
        ->and($options[AccountType::EXPENSE->getLabel()])->toHaveKey($this->expenseAccount->id)
        ->and($options[AccountType::EXPENSE->getLabel()])->not->toHaveKey($costOfSales->id);
});

/**
 * HiTrace, 2026-12-07: an expense is paid straight from the bank and has no
 * payment row, so the Overview read "Money out 0" for a company that records
 * only expenses. Money out is vendor payments plus posted expenses; a
 * cancelled (deleted) expense paid nothing.
 */
it('counts posted expenses in money out on the overview chart', function () {
    FilamentHelper::actingAs(expensePermissions());

    screenExpense(['amount' => 84.50]);
    $deleted = screenExpense(['amount' => 500]);
    app(ExpenseRecorder::class)->delete($deleted, 'Entered twice');

    $chart = new OverviewCashFlowChart;
    $chart->pageFilters = ['start_date' => now()->subDays(2)->toDateString(), 'end_date' => now()->toDateString()];

    $data = (fn (): array => $this->getData())->call($chart);

    expect($data['datasets'][1]['data'])->toBe([0.0, 0.0, 84.5]);
});

/**
 * The Expenses panel on the Overview (as Zoho Books' "Top expenses"): the
 * period's total and the accounts that took most of it. Nothing recorded, or
 * a viewer who may not open Expenses: no panel.
 */
it('shows the expenses panel with the top accounts, and none without expenses or access', function () {
    FilamentHelper::actingAs(expensePermissions());

    $filters = ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->endOfMonth()->toDateString()];

    expect(app(InvoiceHeadlineWidget::class)->expensesPanel($filters))->toBeNull();

    $other = AccountHelper::account('expense');
    screenExpense(['amount' => 300]);
    screenExpense(['amount' => 100, 'expense_account_id' => $other->id]);

    $panel = app(InvoiceHeadlineWidget::class)->expensesPanel($filters);

    expect($panel['breakdown']['items'])->toHaveCount(2)
        ->and($panel['breakdown']['items'][0]['label'])->toBe($this->expenseAccount->name)
        ->and($panel['breakdown']['items'][0]['percent'])->toBe(75)
        ->and($panel['metrics'][0]['value'])->toContain('400');

    FilamentHelper::actingAs([]);

    expect(app(InvoiceHeadlineWidget::class)->expensesPanel($filters))->toBeNull();
});
