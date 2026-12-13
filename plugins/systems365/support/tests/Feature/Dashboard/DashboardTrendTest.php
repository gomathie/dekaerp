<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Systems365\Support\Filament\DashboardTrend;

require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * The Overview group tabs' six-month area charts (DB-10 charts row, user
 * 2026-12-13): every module's chart covers the same months, the current one
 * to today and the five before it, and a module with nothing in six months
 * shows no chart rather than an empty one.
 */
beforeEach(function () {
    App::setLocale('en');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('covers the current month to today and the five months before it, oldest first', function () {
    Carbon::setTestNow(Carbon::parse('2026-03-31 15:00:00'));

    $months = DashboardTrend::months();

    expect($months)->toHaveCount(6)
        ->and($months[0][0]->toDateString())->toBe('2025-10-01')
        ->and($months[0][1]->toDateString())->toBe('2025-10-31')
        // February ends on the 28th: no month overflows into the next.
        ->and($months[4][0]->toDateString())->toBe('2026-02-01')
        ->and($months[4][1]->toDateString())->toBe('2026-02-28')
        ->and($months[5][0]->toDateString())->toBe('2026-03-01')
        ->and($months[5][1]->toDateTimeString())->toBe('2026-03-31 23:59:59');
});

it('builds labels, values and the summary from one value per month', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-13 09:00:00'));

    $chart = DashboardTrend::chart(
        'Sales over time',
        fn (Carbon $start, Carbon $end): float   => (float) $start->month,
        fn (float $total, array $values): string => 'Total '.$total.' over '.count($values),
    );

    expect($chart['title'])->toBe('Sales over time')
        ->and($chart['labels'])->toBe(['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'])
        ->and($chart['values'])->toBe([7.0, 8.0, 9.0, 10.0, 11.0, 12.0])
        ->and($chart['summary'])->toBe('Total 57 over 6')
        ->and($chart['display'])->toBe(['7', '8', '9', '10', '11', '12']);
});

it('shows no chart when every month is zero', function () {
    expect(DashboardTrend::chart('Deliveries', fn (): int => 0, fn (): string => 'none'))->toBeNull();
});

/**
 * Production check of v1.21.12 (2026-12-13): a company with one active month
 * got a lone peak that read as a spike. One month says no direction, and its
 * figure card already shows the amount, so the chart waits for a second.
 */
it('shows no chart while only one month has activity', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-13 09:00:00'));

    $onlyNovember = fn (Carbon $start): float => $start->month === 11 ? 2500.0 : 0.0;
    $novemberAndDecember = fn (Carbon $start): float => $start->month >= 11 ? 2500.0 : 0.0;

    expect(DashboardTrend::chart('Sales over time', $onlyNovember, fn (): string => 'one'))->toBeNull()
        ->and(DashboardTrend::chart('Sales over time', $novemberAndDecember, fn (): string => 'two'))->not->toBeNull();
});

/**
 * The chart's value scale (2026-12-14): each month's value is printed under
 * its name. Below 100,000 it is the whole number, as compact_money() keeps
 * small amounts exact; from 100,000 it shortens so six fit across a card.
 */
it('prints each month\'s value exactly below 100,000 and shortened from there', function () {
    expect(DashboardTrend::axisValue(3750.4))->toBe('3,750')
        ->and(DashboardTrend::axisValue(-120.0))->toBe('-120')
        ->and(DashboardTrend::axisValue(0.0))->toBe('0')
        ->and(DashboardTrend::axisValue(99999.0))->toBe('99,999')
        ->and(DashboardTrend::axisValue(1250000.0))->toBe('1.3M')
        ->and(DashboardTrend::axisValue(-480000.0))->toBe('-480K');
});
