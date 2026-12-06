<?php

namespace Systems365\Support\Filament\Concerns;

use Closure;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\DashboardPeriod;

/**
 * Ported from upstream (aureus/master c31a0db21) for the module dashboards;
 * see docs/completed/dashboards-plan.md. dailyBuckets() deliberately differs.
 *
 * Query factories passed to buildStat() must return an unselected builder:
 * dailyBuckets() adds its own select.
 */
trait HasDashboardMetrics
{
    use BuildsDashboardStats;
    use InteractsWithPageFilters;

    protected function dashboardDateColumn(): string
    {
        return 'created_at';
    }

    protected function dashboardValueColumn(): string
    {
        return 'amount_total';
    }

    protected function buildStat(string $label, string $icon, string $color, Closure $queryFactory, bool $money = false, bool $abs = false, bool $lowerIsBetter = false, ?string $rateColumn = null): Stat
    {
        [$start, $end] = $this->periodRange();

        [$previousStart, $previousEnd] = $this->previousPeriodRange();

        $currentQuery = $queryFactory($start, $end);
        $missingRateCurrencies = $money && $rateColumn !== null
            ? DashboardCurrency::missingRateCurrencies($currentQuery, $currentQuery->getModel()->getTable(), $rateColumn)
            : [];
        $previousQuery = $queryFactory($previousStart, $previousEnd);

        if ($money && $rateColumn !== null) {
            $table = $currentQuery->getModel()->getTable();
            $currentQuery = DashboardCurrency::whereRateIsUsable($currentQuery, $table, $rateColumn);
            $previousQuery = DashboardCurrency::whereRateIsUsable($previousQuery, $table, $rateColumn);
        }

        $current = $this->aggregate($currentQuery, $money);

        $previous = $this->aggregate($previousQuery, $money);

        // The small-base rule (D-DB-1) counts records, which a money total
        // does not tell: one extra count for money tiles only.
        $previousRecords = $money ? (float) $previousQuery->count() : $previous;

        // The sparkline groups like the charts (by day, week or month).
        $series = DashboardPeriod::rollUp($this->dailyBuckets($currentQuery, $money), $start, $end)['values'];

        if ($abs) {
            $current = abs($current);

            $previous = abs($previous);

            $series = array_map('abs', $series);
        }

        $value = $money ? compact_money($current, $this->dashboardCurrency()) : local_number($current);

        $title = $money ? money($current, $this->dashboardCurrency()) : null;

        return $this->themedStat($label, $icon, $color, $value, $current, $previous, $series, $title, $lowerIsBetter, $previousRecords, $money, $this->baselineLabel(), $missingRateCurrencies);
    }

    protected function aggregate(Builder $query, bool $money): float
    {
        return $money
            ? (float) $query->sum($query->qualifyColumn($this->dashboardValueColumn()))
            : (float) $query->count();
    }

    /**
     * One value per day of the period, zero-filled.
     *
     * Upstream loaded every row of the period and grouped them in PHP, which
     * pulls a whole period of invoices into memory on every dashboard refresh.
     * This asks the database for one grouped row per day instead. toBase()
     * keeps the model's global scopes, so the company boundary still applies.
     *
     * @return list<float>
     */
    protected function dailyBuckets(Builder $query, bool $money): array
    {
        [$start, $end] = $this->periodRange();

        $dateColumn = $query->qualifyColumn($this->dashboardDateColumn());

        $valueColumn = $query->qualifyColumn($this->dashboardValueColumn());

        $grammar = $query->getQuery()->getGrammar();

        $day = 'DATE('.$grammar->wrap($dateColumn).')';

        $aggregate = $money ? 'SUM('.$grammar->wrap($valueColumn).')' : 'COUNT(*)';

        $byDay = $query->toBase()
            ->whereBetween($dateColumn, [$start, $end])
            ->selectRaw($day.' as bucket_day, '.$aggregate.' as bucket_value')
            ->groupByRaw($day)
            ->pluck('bucket_value', 'bucket_day')
            ->mapWithKeys(fn ($value, $key): array => [Carbon::parse($key)->format('Y-m-d') => (float) $value]);

        $series = [];

        for ($date = (clone $start)->startOfDay(); $date->lte($end); $date->addDay()) {
            $series[] = round($byDay->get($date->format('Y-m-d'), 0.0), 2);
        }

        return $series;
    }

    /**
     * @return array<string, mixed>
     */
    protected function dashboardFilters(): array
    {
        return $this->pageFilters ?? [];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function periodRange(): array
    {
        $filters = $this->dashboardFilters();

        // No period chosen: the year to date, like every dashboard (U68).
        [$defaultStart, $defaultEnd] = DashboardPeriod::defaultRange();

        $start = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])->startOfDay()
            : $defaultStart;

        $end = ! empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'])->endOfDay()
            : $defaultEnd;

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function previousPeriodRange(): array
    {
        [$start, $end] = $this->periodRange();

        return DashboardPeriod::previous($start, $end);
    }

    protected function dashboardCurrency(): ?string
    {
        return DashboardCurrency::displayCurrencyName($this->pageFilters ?? []);
    }
}
