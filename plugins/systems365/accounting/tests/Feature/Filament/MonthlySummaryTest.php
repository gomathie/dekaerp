<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\AgedPayable;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\AgedReceivable;
use Systems365\Accounting\Filament\Pages\Overview;
use Systems365\Accounting\Services\MonthlySummary;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\ReportPdf;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../Helpers/ReportHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('accounting');
    TestBootstrapHelper::ensurePluginInstalled('sales');
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->whereIn('name', ['accounts', 'accounting', 'sales', 'invoices'])->update([
        'is_installed' => true,
        'is_active'    => true,
        'updated_at'   => now(),
    ]);

    Package::$plugins = Plugin::all()->keyBy('name');
    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->user = FilamentHelper::actingAs([
        'page_accounting_overview',
        'page_accounting_aged_receivable',
        'page_accounting_aged_payable',
    ]);
    $this->company = AccountHelper::company();
    monthlySummaryGrantPlugins($this->company, ['accounting', 'sales', 'invoices']);
});

function monthlySummaryGrantPlugins(Company $company, array $plugins): void
{
    foreach (Plugin::query()->whereIn('name', $plugins)->get() as $plugin) {
        DB::table('company_plugin')->insertOrIgnore([
            'company_id' => $company->getKey(),
            'plugin_id'  => $plugin->getKey(),
        ]);
    }

    PluginAccess::flush();
}

function monthlySummaryValue(array $report, string $label): ?array
{
    foreach ($report['tables'][0]['rows'] as $row) {
        if (($row['cells'][0] ?? null) === $label) {
            return $row['cells'];
        }
    }

    return null;
}

function monthlySummaryPayment(Company $company, PaymentType $type, float $amount, string $date, PaymentStatus $status): void
{
    DB::table('accounts_account_payments')->insert([
        'company_id'                     => $company->getKey(),
        'payment_type'                   => $type->value,
        'state'                          => $status->value,
        'date'                           => $date,
        'amount'                         => $amount,
        'amount_company_currency_signed' => $type === PaymentType::RECEIVE ? $amount : -$amount,
        'created_at'                     => now(),
        'updated_at'                     => now(),
    ]);
}

function monthlySummaryExpense(Company $company, float $amount, string $date, MoveState $moveState): Expense
{
    $move = Move::factory()->create([
        'company_id' => $company->getKey(),
        'move_type'  => MoveType::ENTRY,
        'state'      => $moveState,
    ]);

    $expense = Expense::factory()->create([
        'company_id'           => $company->getKey(),
        'amount'               => $amount,
        'amount_total'         => $amount,
        'amount_total_company' => $amount,
        'date'                 => $date,
    ]);

    $expense->forceFill(['move_id' => $move->getKey()])->saveQuietly();

    return $expense->refresh();
}

it('uses the invoiced sales count and revenue rules and excludes drafts, cancellations and other companies', function (): void {
    $income = AccountHelper::account('income');
    $partner = AccountHelper::partner();
    $posted = ReportHelper::postedSaleDueOn('2026-10-12', '2026-10-20', 1, 125, $income, $partner);
    ReportHelper::postedSale('2026-09-12', 1, 50, $income, $partner);
    ReportHelper::draftSale('2026-10-13', 1, 900, $income, $partner);
    $vendor = AccountHelper::partner();
    $payableAccount = AccountHelper::account('expense');
    ReportHelper::postedBillDueOn('2026-10-12', '2026-10-20', 1, 85, $payableAccount, $vendor);
    monthlySummaryPayment($this->company, PaymentType::RECEIVE, 150, '2026-10-10', PaymentStatus::PAID);
    monthlySummaryPayment($this->company, PaymentType::RECEIVE, 50, '2026-10-20', PaymentStatus::IN_PROCESS);
    monthlySummaryPayment($this->company, PaymentType::RECEIVE, 999, '2026-10-12', PaymentStatus::DRAFT);
    monthlySummaryPayment($this->company, PaymentType::RECEIVE, 70, '2026-09-12', PaymentStatus::PAID);
    monthlySummaryPayment($this->company, PaymentType::SEND, 40, '2026-10-11', PaymentStatus::PAID);
    $paidExpense = monthlySummaryExpense($this->company, 25, '2026-10-04', MoveState::POSTED);
    monthlySummaryExpense($this->company, 1000, '2026-10-05', MoveState::DRAFT);

    $cancelled = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner, AccountHelper::saleJournal(), [
        'invoice_date' => '2026-10-14',
        'date'         => '2026-10-14',
    ]);
    $cancelled->forceFill([
        'state'               => MoveState::CANCEL,
        'amount_total'        => 700,
        'amount_total_signed' => 700,
    ])->saveQuietly();

    $otherCompany = CompanyHelper::asNobody(fn (): Company => Company::factory()->create());

    CompanyHelper::asNobody(function () use ($otherCompany): void {
        $account = Account::factory()->income()->create([
            'currency_id' => AccountHelper::currency()->getKey(),
        ]);
        $journal = Journal::factory()->sale()->create([
            'company_id'         => $otherCompany->getKey(),
            'currency_id'        => AccountHelper::currency()->getKey(),
            'default_account_id' => $account->getKey(),
        ]);

        Move::factory()->posted()->invoice()->create([
            'company_id'            => $otherCompany->getKey(),
            'journal_id'            => $journal->getKey(),
            'currency_id'           => $journal->currency_id,
            'partner_id'            => null,
            'commercial_partner_id' => null,
            'name'                  => 'FOREIGN-MONTHLY-SUMMARY',
            'invoice_date'          => '2026-10-10',
            'date'                  => '2026-10-10',
            'amount_total'          => 9900,
            'amount_total_signed'   => 9900,
        ]);
    });

    monthlySummaryPayment($otherCompany, PaymentType::RECEIVE, 9000, '2026-10-10', PaymentStatus::PAID);

    $report = app(MonthlySummary::class)->report('2026-10-01');
    $sales = monthlySummaryValue($report, __('accounting::monthly-summary.invoiced-sales'));
    $previous = monthlySummaryValue($report, __('accounting::monthly-summary.previous-month'));
    $received = monthlySummaryValue($report, __('accounting::monthly-summary.received'));
    $expenseRow = monthlySummaryValue($report, $paidExpense->expenseAccount->name);
    $receivable = monthlySummaryValue($report, __('accounting::monthly-summary.total-owed'));
    $overdueRows = array_values(array_filter($report['tables'][0]['rows'], fn (array $row): bool => ($row['cells'][0] ?? null) === __('accounting::monthly-summary.overdue')));
    $payableData = ReportHelper::data(AgedPayable::class, 'agedPayableData', ['as_of_date' => '2026-10-31']);
    $receivableData = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', ['as_of_date' => '2026-10-31']);
    $payableTotal = array_sum(array_column($payableData['partners'], 'total'));
    $receivableTotal = array_sum(array_column($receivableData['partners'], 'total'));
    $payableOverdue = array_sum(array_map(fn (array $partnerData): float => (float) $partnerData['period_1'] + (float) $partnerData['period_2'] + (float) $partnerData['period_3'] + (float) $partnerData['period_4'] + (float) $partnerData['older'], $payableData['partners']));
    $receivableOverdue = array_sum(array_map(fn (array $partnerData): float => (float) $partnerData['period_1'] + (float) $partnerData['period_2'] + (float) $partnerData['period_3'] + (float) $partnerData['period_4'] + (float) $partnerData['older'], $receivableData['partners']));

    expect($sales)->not->toBeNull()
        ->and($sales[1])->toBe('1')
        ->and($sales[2])->toBe(money((float) $posted->amount_total_signed, $this->company->currency?->name))
        ->and($previous)->not->toBeNull()
        ->and($previous[1])->toBe('1')
        ->and($previous[2])->toBe(money(50, $this->company->currency?->name))
        ->and($received[2])->toBe(money(200, $this->company->currency?->name))
        ->and($expenseRow[2])->toBe(money(25, $this->company->currency?->name))
        ->and($receivable[2])->toBe(money($receivableTotal, $this->company->currency?->name))
        ->and($overdueRows[0]['cells'][2])->toBe(money($receivableOverdue, $this->company->currency?->name))
        ->and($overdueRows[1]['cells'][2])->toBe(money($payableOverdue, $this->company->currency?->name))
        ->and($payableTotal)->toBe(85.0)
        ->and($cancelled->refresh()->state)->toBe(MoveState::CANCEL);
});

it('refuses monthly summary service calls without money figures or the accounting overview permission', function (): void {
    expect(fn () => app(MonthlySummary::class)->report('2026-10-01'))
        ->not->toThrow(AuthorizationException::class);

    $this->user->forceFill(['can_see_money_figures' => false])->saveQuietly();

    expect(fn () => app(MonthlySummary::class)->report('2026-10-01'))
        ->toThrow(AuthorizationException::class, __('accounting::monthly-summary.unavailable'));

    $user = FilamentHelper::actingAs([]);

    expect($user->can('page_accounting_overview'))->toBeFalse()
        ->and(DashboardAccess::mayViewMoney())->toBeTrue()
        ->and(fn () => app(MonthlySummary::class)->report('2026-10-01'))
        ->toThrow(AuthorizationException::class, __('accounting::monthly-summary.unavailable'));
});

it('refuses the all-companies view and invalid month values with pinned messages', function (): void {
    FilamentHelper::actingAs(['page_accounting_overview', 'bypass_company_scope']);
    session([CompanyContext::SCOPE_MODE_SESSION_KEY => CompanyContext::SCOPE_MODE_ALL]);

    expect(fn () => app(MonthlySummary::class)->report('2026-10-01'))
        ->toThrow(AuthorizationException::class, __('accounting::monthly-summary.unavailable'));

    FilamentHelper::actingAs(['page_accounting_overview']);

    expect(fn () => app(MonthlySummary::class)->report('2026-13-40'))
        ->toThrow(ValidationException::class, __('accounting::monthly-summary.invalid-month'));
});

it('requires membership of the selected company even when the user has the page permission', function (): void {
    $this->user->allowedCompanies()->detach($this->company->getKey());
    app()->forgetInstance(CompanyContext::class);

    expect(fn () => app(MonthlySummary::class)->report('2026-10-01'))
        ->toThrow(AuthorizationException::class, __('accounting::monthly-summary.unavailable'));
});

it('omits sections for modules that are switched off for this company', function (): void {
    DB::table('company_plugin')
        ->where('company_id', $this->company->getKey())
        ->whereIn('plugin_id', Plugin::query()->whereIn('name', ['accounting', 'sales', 'invoices'])->select('id'))
        ->delete();
    PluginAccess::flush();

    $report = app(MonthlySummary::class)->report('2026-10-01');

    expect($report['tables'][0]['rows'])->toBeEmpty()
        ->and(ReportPdf::html($report))->toContain(e(__('accounting::monthly-summary.no-sections')));
});

it('downloads the one-company monthly summary PDF from the Accounting overview', function (): void {
    expect(Overview::canAccess())->toBeTrue();

    Livewire::test(Overview::class)
        ->assertActionVisible('monthlySummary')
        ->callAction('monthlySummary', data: ['month' => '2026-10-01'])
        ->assertFileDownloaded(contentType: 'application/pdf');
});

it('defines every summary translation in all supported locales', function (): void {
    foreach (['ar', 'en', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        $translations = require base_path("plugins/systems365/accounting/resources/lang/{$locale}/monthly-summary.php");

        expect($translations)->toHaveKeys([
            'action', 'month-picker', 'title', 'unavailable', 'invalid-month', 'month', 'item', 'count', 'amount',
            'no-sections', 'sales', 'invoiced-sales', 'previous-month', 'payments', 'received', 'expenses', 'other',
            'receivables', 'payables', 'total-owed', 'overdue', 'balance-note',
        ]);
    }
});
