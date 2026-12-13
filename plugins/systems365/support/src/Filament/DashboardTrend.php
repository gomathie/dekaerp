<?php

namespace Systems365\Support\Filament;

use Closure;
use Illuminate\Support\Carbon;

/**
 * The six-month area chart a module may add to its Overview figures (DB-10
 * charts row, approved mockup, user 2026-12-13: "build the area charts").
 *
 * One rule for the months, so every module's chart covers the same span:
 * the current calendar month (to today) and the five before it, oldest
 * first. The span does not follow the period filter: the chart shows the
 * recent direction, the figures beside it the chosen period.
 *
 * Each module supplies only the value of one month, read through its own
 * company-scoped queries; nothing here reads a table.
 */
class DashboardTrend
{
    public const MONTHS = 6;

    /**
     * @return list<array{0: Carbon, 1: Carbon}>
     */
    public static function months(?Carbon $today = null): array
    {
        $today ??= now();
        $months = [];

        for ($back = self::MONTHS - 1; $back >= 0; $back--) {
            $start = $today->copy()->startOfMonth()->subMonthsNoOverflow($back);
            $end = $back === 0 ? $today->copy()->endOfDay() : $start->copy()->endOfMonth();

            $months[] = [$start, $end];
        }

        return $months;
    }

    /**
     * Builds the chart, or null when every month is zero: an empty chart
     * says nothing and takes a whole row.
     *
     * @param  Closure(Carbon, Carbon): (float|int)  $valueFor  one month's value
     * @param  Closure(float, list<float>): string  $summary  the line under the title, from the total and the values
     * @return array{title: string, summary: string, labels: list<string>, values: list<float>}|null
     */
    public static function chart(string $title, Closure $valueFor, Closure $summary): ?array
    {
        $labels = [];
        $values = [];

        foreach (static::months() as [$start, $end]) {
            $labels[] = $start->translatedFormat('M');
            $values[] = round((float) $valueFor($start, $end), 2);
        }

        if (array_filter($values, fn (float $value): bool => $value != 0.0) === []) {
            return null;
        }

        return [
            'title'   => $title,
            'summary' => $summary(array_sum($values), $values),
            'labels'  => $labels,
            'values'  => $values,
        ];
    }
}
