<?php

namespace Systems365\Support\Filament;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Throwable;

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
     * A chart needs activity in at least this many months. With one, the
     * area is a lone peak that reads as a spike, not a direction (production
     * check of v1.21.12, 2026-12-13); the figure card already shows the
     * amount, so the chart adds nothing until a second month has activity.
     */
    public const MIN_ACTIVE_MONTHS = 2;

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
     * Builds the chart, or null when fewer than MIN_ACTIVE_MONTHS months have
     * a value: an empty chart says nothing and takes a whole row, and a
     * single month is a spike.
     *
     * `display` is each month's value as printed under its name (the chart's
     * value scale, 2026-12-14: the area alone could not answer "how many in
     * October?").
     *
     * @param  Closure(Carbon, Carbon): (float|int)  $valueFor  one month's value
     * @param  Closure(float, list<float>): string  $summary  the line under the title, from the total and the values
     * @return array{title: string, summary: string, labels: list<string>, values: list<float>, display: list<string>}|null
     */
    public static function chart(string $title, Closure $valueFor, Closure $summary): ?array
    {
        $labels = [];
        $values = [];

        foreach (static::months() as [$start, $end]) {
            $labels[] = $start->translatedFormat('M');
            $values[] = round((float) $valueFor($start, $end), 2);
        }

        if (count(array_filter($values, fn (float $value): bool => $value != 0.0)) < self::MIN_ACTIVE_MONTHS) {
            return null;
        }

        return [
            'title'   => $title,
            'summary' => $summary(array_sum($values), $values),
            'labels'  => $labels,
            'values'  => $values,
            'display' => array_map(static::axisValue(...), $values),
        ];
    }

    /**
     * One month's value under the chart, without currency (the summary line
     * names it) so six fit across a card. Below 100,000 it is the whole
     * number, as compact_money() keeps small amounts exact (user,
     * 2026-11-25: "3.8K" for 3,750 looked wrong); from 100,000 it shortens.
     */
    public static function axisValue(float $value): string
    {
        if (abs($value) < 100000) {
            return number_format(round($value));
        }

        try {
            $short = Number::abbreviate($value, maxPrecision: 1);
        } catch (Throwable) {
            $short = false;
        }

        return is_string($short) ? $short : number_format(round($value));
    }
}
