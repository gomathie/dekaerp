<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\AgedReceivable;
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

    FilamentHelper::actingAs(['page_accounting_aged_receivable']);

    $this->income = AccountHelper::account('income');
    $this->expense = AccountHelper::account('expense');
    $this->partner = AccountHelper::partner();
});

it('renders the aged receivable page', function () {
    Livewire::test(AgedReceivable::class)->assertOk()->call('showReport')->assertOk();
});

it('places an invoice that is not yet due in the at-date bucket', function () {
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-04-15', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', ['as_of_date' => '2026-03-31']);

    $row = $data['partners'][$this->partner->id] ?? null;

    expect($row)->not->toBeNull()
        ->and((float) $row['at_date'])->toBe(200.0)
        ->and((float) $row['total'])->toBe(200.0);
});

it('places an invoice overdue by less than one period in the first bucket', function () {
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-03-20', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', [
        'as_of_date' => '2026-03-31',
        'period'     => 30,
    ]);

    $row = $data['partners'][$this->partner->id];

    expect((float) $row['period_1'])->toBe(200.0)
        ->and((float) $row['at_date'])->toBe(0.0);
});

it('places an invoice overdue by more than one period in the second bucket', function () {
    ReportHelper::postedSaleDueOn('2026-01-01', '2026-02-10', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', [
        'as_of_date' => '2026-03-31',
        'period'     => 30,
    ]);

    $row = $data['partners'][$this->partner->id];

    expect((float) $row['period_2'])->toBe(200.0)
        ->and((float) $row['period_1'])->toBe(0.0);
});

it('totals every bucket for a partner', function () {
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-04-15', 1, 100, $this->income, $this->partner);
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-03-20', 1, 50, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', [
        'as_of_date' => '2026-03-31',
        'period'     => 30,
    ]);

    $row = $data['partners'][$this->partner->id];

    $buckets = (float) $row['at_date'] + (float) $row['period_1'] + (float) $row['period_2']
        + (float) $row['period_3'] + (float) $row['period_4'] + (float) $row['older'];

    expect((float) $row['total'])->toBe(150.0)
        ->and($buckets)->toBe((float) $row['total']);
});

it('excludes draft invoices from the ageing', function () {
    ReportHelper::draftSale('2026-03-01', 9, 100, $this->income, $this->partner);
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-04-15', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', ['as_of_date' => '2026-03-31']);

    expect((float) $data['partners'][$this->partner->id]['total'])->toBe(200.0);
});

it('keeps only the selected partner when filtering', function () {
    $other = AccountHelper::partner();

    ReportHelper::postedSaleDueOn('2026-03-01', '2026-04-15', 2, 100, $this->income, $this->partner);
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-04-15', 5, 100, $this->income, $other);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', [
        'as_of_date' => '2026-03-31',
        'partners'   => [$this->partner->id],
    ]);

    expect($data['partners'])->toHaveKey($this->partner->id)
        ->and($data['partners'])->not->toHaveKey($other->id);
});

/**
 * UF-041 (upstream #1722), 2026-12-19: an instalment is aged from its own due
 * date. It was aged from the invoice's, the last instalment's, and a late
 * first instalment was shown as not due. The customer's own lines agree.
 */
it('ages an instalment from its own due date', function () {
    $invoice = ReportHelper::postedSaleDueOn('2026-01-01', '2026-06-30', 2, 100, $this->income, $this->partner);

    DB::table('accounts_account_move_lines')
        ->where('move_id', $invoice->id)
        ->where('display_type', 'payment_term')
        ->update(['date_maturity' => '2026-03-20']);

    $component = Livewire::test(AgedReceivable::class)
        ->set('data.as_of_date', '2026-03-31')
        ->set('data.period', 30);

    $row = $component->instance()->agedReceivableData()['partners'][$this->partner->id];
    $line = $component->instance()->getPartnerLines($this->partner->id)[0];

    expect((float) $row['period_1'])->toBe(200.0)
        ->and((float) $row['at_date'])->toBe(0.0)
        ->and((float) $line['period_1'])->toBe(200.0);
});

/**
 * User, 2026-12-20: a report as of a past date shows what was open on that
 * date. It read today's balances, so an invoice paid in March was missing
 * from the report as of 28 February.
 */
it('shows what was still open on a past date, before later payments', function () {
    $invoice = ReportHelper::postedSaleDueOn('2026-01-01', '2026-01-31', 2, 100, $this->income, $this->partner);

    $this->travelTo('2026-02-10');
    AccountHelper::pay($invoice, 50);
    $this->travelTo('2026-03-15');
    AccountHelper::pay($invoice->refresh(), 150);

    $totalAt = function (string $date): ?float {
        $component = Livewire::test(AgedReceivable::class)->set('data.as_of_date', $date);
        $row = $component->instance()->agedReceivableData()['partners'][$this->partner->id] ?? null;
        $lines = $component->instance()->getPartnerLines($this->partner->id);

        expect(round(array_sum(array_map(
            fn (array $line): float => $line['at_date'] + $line['period_1'] + $line['period_2'] + $line['period_3'] + $line['period_4'] + $line['older'],
            $lines,
        )), 2))->toBe(round((float) ($row['total'] ?? 0), 2));

        return $row === null ? null : (float) $row['total'];
    };

    expect($totalAt('2026-02-09'))->toBe(200.0)
        ->and($totalAt('2026-02-10'))->toBe(150.0)
        ->and($totalAt('2026-02-28'))->toBe(150.0)
        ->and($totalAt('2026-03-15'))->toBeNull();
});

it('leaves out an invoice dated after the chosen date', function () {
    ReportHelper::postedSaleDueOn('2026-03-01', '2026-03-31', 2, 100, $this->income, $this->partner);

    $data = ReportHelper::data(AgedReceivable::class, 'agedReceivableData', ['as_of_date' => '2026-02-28']);

    expect($data['partners'])->not->toHaveKey($this->partner->id);
});
