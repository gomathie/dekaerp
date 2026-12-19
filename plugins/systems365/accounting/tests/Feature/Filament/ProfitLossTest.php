<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Account;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\ProfitLoss;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';
require_once __DIR__.'/../../Helpers/ReportHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounting');

    DB::table('plugins')->whereIn('name', ['accounts', 'accounting'])->update([
        'is_installed' => true,
        'is_active'    => true,
        'updated_at'   => now(),
    ]);

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    FilamentHelper::actingAs(['page_accounting_profit_loss']);

    $this->income = AccountHelper::account('income');
    $this->expense = AccountHelper::account('expense');
    $this->partner = AccountHelper::partner();
});

it('renders the profit and loss page', function () {
    Livewire::test(ProfitLoss::class)->assertOk()->call('showReport')->assertOk();
});

/**
 * User, 2026-12-01: accounting reports run on demand, like the table
 * reports. Opening the page draws only the filters; Show report draws the
 * figures and the exports; changing a filter hides them until shown again.
 */
it('shows the profit and loss figures only after show report, and again after a filter changes', function () {
    $component = Livewire::test(ProfitLoss::class)
        ->assertSee(__('support::report-pdf.on-demand.heading'))
        ->assertDontSee('Profit & Loss Report', false)
        ->assertActionHidden('excel')
        ->assertActionHidden('pdf');

    $component->call('showReport')
        ->assertSee('Profit & Loss Report', false)
        ->assertActionVisible('excel')
        ->assertActionVisible('pdf');

    $component->set('data.journals', [])
        ->assertDontSee('Profit & Loss Report', false)
        ->assertActionHidden('pdf');
});

it('reports posted revenue in the revenue section', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect((float) $data['sections'][0]['total'])->toBe(200.0);
});

it('reports a profit equal to revenue when there are no expenses', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect((float) $data['net_income'])->toBe(200.0)
        ->and($data['is_profit'])->toBeTrue();
});

it('nets expenses against revenue', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);
    ReportHelper::postedBill('2026-03-12', 1, 60, $this->expense, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    $revenue = (float) $data['sections'][0]['total'];
    $expenses = (float) $data['sections'][1]['total'];

    expect($revenue)->toBe(200.0)
        ->and($expenses)->toBe(60.0)
        ->and((float) $data['net_income'])->toBe($revenue - $expenses);
});

it('reports a loss when expenses exceed revenue', function () {
    ReportHelper::postedSale('2026-03-10', 1, 50, $this->income, $this->partner);
    ReportHelper::postedBill('2026-03-12', 1, 300, $this->expense, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect((float) $data['net_income'])->toBe(-250.0)
        ->and($data['is_profit'])->toBeFalse();
});

it('excludes revenue posted outside the period', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);
    ReportHelper::postedSale('2026-06-10', 9, 100, $this->income, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect((float) $data['sections'][0]['total'])->toBe(200.0);
});

it('excludes draft revenue that was never posted', function () {
    ReportHelper::draftSale('2026-03-10', 7, 100, $this->income, $this->partner);
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect((float) $data['sections'][0]['total'])->toBe(200.0);
});

it('drops revenue when filtering on an unrelated journal', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner, AccountHelper::saleJournal());

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', [
        'date_range' => '2026-03-01 - 2026-03-31',
        'journals'   => [AccountHelper::generalJournal()->id],
    ]);

    expect((float) $data['sections'][0]['total'])->toBe(0.0);
});

/**
 * Put a posted bill's product line on the given account. The helper's bill
 * line carries a goods product, which books to the company's cost of goods
 * sold account whatever account the test names (user decision 2026-12-01),
 * so a test that needs a plain expense sets the account on the posted line.
 */
function billOnAccount(string $date, float $amount, Account $account, $partner): void
{
    $bill = ReportHelper::postedBill($date, 1, $amount, $account, $partner);

    DB::table('accounts_account_move_lines')
        ->where('move_id', $bill->id)
        ->where('display_type', 'product')
        ->update(['account_id' => $account->id]);
}

/**
 * User, 2026-12-07 (HiTrace, as Zoho Books): cost of goods sold stands in its
 * own section with gross profit under it, and the other expenses follow. Net
 * profit is unchanged. A company that used no cost-of-sales account keeps the
 * two sections it had.
 */
it('shows cost of goods sold apart from expenses, with gross profit under it', function () {
    $costOfSales = Account::factory()->expense()->create([
        'account_type' => AccountType::EXPENSE_DIRECT_COST,
        'currency_id'  => AccountHelper::currency()->id,
    ]);

    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);
    billOnAccount('2026-03-11', 80, $costOfSales, $this->partner);
    billOnAccount('2026-03-12', 60, $this->expense, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect($data['sections'])->toHaveCount(3)
        ->and($data['sections'][1]['title'])->toBe('COST OF GOODS SOLD')
        ->and((float) $data['sections'][1]['total'])->toBe(80.0)
        ->and($data['sections'][1]['subtotal']['label'])->toBe('Gross Profit')
        ->and((float) $data['sections'][1]['subtotal']['amount'])->toBe(120.0)
        ->and(collect($data['sections'][2]['accounts'])->pluck('id')->all())->toBe([$this->expense->id])
        ->and((float) $data['sections'][2]['total'])->toBe(60.0)
        ->and((float) $data['net_income'])->toBe(60.0);

    Livewire::test(ProfitLoss::class)
        ->set('data.date_range', '2026-03-01 - 2026-03-31')
        ->call('showReport')
        ->assertSee('Gross Profit');
});

it('keeps two sections and no gross profit line when no cost of goods sold account was used', function () {
    ReportHelper::postedSale('2026-03-10', 2, 100, $this->income, $this->partner);
    billOnAccount('2026-03-12', 60, $this->expense, $this->partner);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);

    expect($data['sections'])->toHaveCount(2)
        ->and(collect($data['sections'])->contains(fn (array $section): bool => isset($section['subtotal'])))->toBeFalse();
});

/**
 * UF-041 (upstream #1727), 2026-12-19: an expense account left in credit was
 * shown without its sign and added to expenses.
 */
it('takes an expense account left in credit off the expenses', function () {
    $refunded = AccountHelper::account('expense');

    ReportHelper::postedSale('2026-03-10', 5, 100, $this->income, $this->partner);
    billOnAccount('2026-03-12', 300, $this->expense, $this->partner);

    $refund = AccountHelper::invoice(MoveType::IN_REFUND, $this->partner, null, ['invoice_date' => '2026-03-15', 'date' => '2026-03-15']);
    AccountHelper::productLine($refund, $refunded, qty: 1, priceUnit: 100);
    AccountHelper::post($refund);

    DB::table('accounts_account_move_lines')
        ->where('move_id', $refund->id)
        ->where('display_type', 'product')
        ->update(['account_id' => $refunded->id]);

    $data = ReportHelper::data(ProfitLoss::class, 'profitLossData', ['date_range' => '2026-03-01 - 2026-03-31']);
    $expenses = $data['sections'][1];

    expect((float) ReportHelper::rowValue($expenses['accounts'], $refunded->id))->toBe(-100.0)
        ->and((float) $expenses['total'])->toBe(200.0)
        ->and((float) $data['net_income'])->toBe(300.0);
});
