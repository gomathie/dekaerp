<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Accounting\Filament\Clusters\Accounting\Pages\BankReconciliation as BankReconciliationPage;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\CashFlow;
use Systems365\Accounting\Filament\OverviewCard;
use Systems365\Accounting\Filament\Pages\Overview;
use Systems365\Accounting\Filament\Widgets\AccountingHeadlineWidget;
use Systems365\Accounting\Filament\Widgets\JournalChartsWidget;
use Systems365\Accounting\Services\BankReconciliation;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/DashboardWidgetGuardHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * Accounting on the combined Overview (accounting plan A5): cash at bank,
 * bank lines to reconcile and draft entries, shown only to users who may
 * open the Accounting overview.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounting');

    DB::table('plugins')->whereIn('name', ['accounts', 'accounting'])->update([
        'is_installed' => true,
        'is_active'    => true,
        'updated_at'   => now(),
    ]);

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('computes cash at bank, lines to reconcile and draft entries', function () {
    FilamentHelper::actingAs(['page_accounting_overview']);

    $bank = AccountHelper::bankJournal();
    $bankAccount = Account::query()->findOrFail($bank->default_account_id);

    $posted = AccountHelper::journalEntry($bank);
    AccountHelper::entryLine($posted, $bankAccount, 750, 0);
    AccountHelper::entryLine($posted, Account::factory()->create(['account_type' => AccountType::EQUITY]), 0, 750);
    AccountHelper::post($posted);

    $before = OverviewCard::figures()['drafts'];
    AccountHelper::journalEntry($bank);

    $statement = BankStatement::create(['company_id' => $bank->company_id, 'journal_id' => $bank->id, 'name' => 'S', 'date' => now()->toDateString()]);
    BankStatementLine::create(['statement_id' => $statement->id, 'journal_id' => $bank->id, 'date' => now()->toDateString(), 'amount' => 20]);

    $figures = OverviewCard::figures();

    expect($figures['cash'])->toBeGreaterThanOrEqual(750.0)
        ->and($figures['cash_accounts'])->not->toBeEmpty()
        ->and($figures['cash_accounts'][0])->toHaveKeys(['account', 'currency', 'amount', 'company_amount'])
        ->and($figures['to_reconcile'])->toBeGreaterThanOrEqual(1)
        ->and($figures['drafts'])->toBe($before + 1)
        ->and(OverviewCard::attention()[0]['count'])->toBe($figures['to_reconcile']);
});

/**
 * The Accounting tab's six-month area chart, "Money in and out" (DB-10
 * charts row, user 2026-12-13): each month's net movement on bank and cash,
 * from the same posted-ledger rule as Cash at bank. A draft entry and an
 * entry outside the six months do not count.
 */
it('charts each month\'s net money in and out on bank and cash over six months', function () {
    FilamentHelper::actingAs(['page_accounting_overview']);

    $bank = AccountHelper::bankJournal();
    $bankAccount = Account::query()->findOrFail($bank->default_account_id);
    $equity = Account::factory()->create(['account_type' => AccountType::EQUITY]);

    $valuesOf = fn (): array => (OverviewCard::data()['chart'])()['values'] ?? array_fill(0, 6, 0.0);
    $before = $valuesOf();

    $entry = function (string $date, float $in, float $out) use ($bank, $bankAccount, $equity): void {
        $move = AccountHelper::journalEntry($bank, ['date' => $date]);
        AccountHelper::entryLine($move, $bankAccount, $in, $out);
        AccountHelper::entryLine($move, $equity, $out, $in);
        AccountHelper::post($move);
    };

    $entry(now()->toDateString(), 500, 0);
    $entry(now()->startOfMonth()->subMonthsNoOverflow(2)->addDays(3)->toDateString(), 0, 120);
    $entry(now()->startOfMonth()->subMonthsNoOverflow(8)->toDateString(), 999, 0);

    $draft = AccountHelper::journalEntry($bank);
    AccountHelper::entryLine($draft, $bankAccount, 7000, 0);

    $after = $valuesOf();
    $chart = (OverviewCard::data()['chart'])();

    expect(round($after[5] - $before[5], 2))->toBe(500.0)
        ->and(round($after[3] - $before[3], 2))->toBe(-120.0)
        ->and(round(array_sum($after) - array_sum($before), 2))->toBe(380.0)
        ->and($chart['title'])->toBe('Money in and out')
        ->and($chart['labels'])->toHaveCount(6);
});

it('shows the card and the section only to users who may open the accounting overview', function () {
    FilamentHelper::actingAs([]);

    // OverviewCard::visible() is exactly the card's registered visibility.
    // Not DashboardCardRegistry::visible(): that runs every module's card,
    // and Inventory's queries its tables, absent from this suite.
    expect(OverviewCard::visible())->toBeFalse();

    FilamentHelper::actingAs(['page_accounting_overview']);

    expect(OverviewCard::visible())->toBeTrue()
        ->and(OverviewCard::data()['items'])->toHaveCount(3);
});

it('follows the dashboard switches like the other money dashboards', function () {
    $user = FilamentHelper::actingAs(['page_accounting_overview']);

    expect(Overview::canAccess())->toBeTrue()
        ->and(OverviewCard::visible())->toBeTrue()
        ->and(JournalChartsWidget::canView())->toBeTrue();

    // Money figures off: the page and its amounts stay hidden. The
    // permission is still held, so lists elsewhere are unaffected.
    $user->forceFill(['can_see_money_figures' => false])->save();

    expect(Overview::canAccess())->toBeFalse()
        ->and(OverviewCard::visible())->toBeFalse()
        ->and(JournalChartsWidget::canView())->toBeFalse();

    $user->forceFill(['can_see_dashboard' => false, 'can_see_money_figures' => true])->save();

    expect(Overview::canAccess())->toBeFalse();
});

/**
 * Plan #9 R-4 and dashboard plan DB-8 (2026-11-25): "Cash at bank" counts
 * reconciled money only, says so, and opens the reconciliation page - but
 * only for someone who may open it.
 */
it('says cash at bank is reconciled money and links it to reconciliation only for someone who may reconcile', function () {
    FilamentHelper::actingAs(['page_accounting_overview', BankReconciliation::PERMISSION]);

    $cash = app(AccountingHeadlineWidget::class)->headlineStats([])[0];

    expect($cash->getLabel())->toBe(__('accounting::filament/overview-card.cash'))
        ->and((string) $cash->getDescription())->toBe(__('accounting::filament/overview-card.cash-hint'))
        ->and(OverviewCard::cashUrl())->toBe(BankReconciliationPage::getUrl());

    FilamentHelper::actingAs(['page_accounting_overview', 'page_accounting_cash_flow']);

    expect(BankReconciliationPage::canAccess())->toBeFalse()
        ->and(OverviewCard::cashUrl())->toBe(CashFlow::getUrl());

    FilamentHelper::actingAs(['page_accounting_overview']);

    expect(OverviewCard::cashUrl())->toBeNull();
});

/**
 * Dashboard plan DB-3 (2026-11-25, the module the 2026-11-23 sweep left
 * out): the Accounting overview's journal cards are absent without the
 * page permission or once Accounting is off for the company.
 */
it('shows the journal cards only with the overview permission and the module', function () {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();

    expect(DashboardWidgetGuardHelper::visibility([JournalChartsWidget::class], 'accounting', $company, ['page_accounting_overview']))
        ->toBe(DashboardWidgetGuardHelper::guarded([JournalChartsWidget::class]));
});

it('contributes an Accounting section with its headline figures', function () {
    FilamentHelper::actingAs(['page_accounting_overview']);

    expect(OverviewRegistry::visible())->toHaveKey('accounting')
        ->and(OverviewRegistry::visible()['accounting']['headline'])->toBe(AccountingHeadlineWidget::class)
        ->and(app(AccountingHeadlineWidget::class)->headlineStats([]))->toHaveCount(3);
});
