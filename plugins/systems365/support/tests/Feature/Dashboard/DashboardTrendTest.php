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
        ->and($chart['summary'])->toBe('Total 57 over 6');
});

it('shows no chart when every month is zero', function () {
    expect(DashboardTrend::chart('Deliveries', fn (): int => 0, fn (): string => 'none'))->toBeNull();
});
