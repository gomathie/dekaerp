<?php

namespace Systems365\Support\Filament\Tables;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Malzariey\FilamentDaterangepickerFilter\Filters\DateRangeFilter;
use Throwable;

/**
 * The one period control of the table reports (U112, owner 2026-12-14: "one
 * shared picker"). Sales, purchases, logistics and stock reports each had
 * their own way to choose a period: a from/until pair in the filters, or a
 * header button. This is the same range picker the accounting reports use,
 * with its quick choices (this month, last month, this year, and more), so a
 * period is chosen the same way on every report.
 *
 * The state is one string, "d/m/Y - d/m/Y". `range()` reads it, for a report
 * whose dates sit inside its sums (Stock value) rather than in a WHERE.
 * "Until" is the whole closing day: the picker sends the start of the first
 * day and the end of the last.
 */
class PeriodFilter
{
    public const NAME = 'period';

    protected const FORMAT = 'd/m/Y';

    protected const SEPARATOR = ' - ';

    /**
     * @param  string|Closure|null  $column  The date column to filter; a
     *                                       closure `(Builder, Carbon $from, Carbon $until)` for a date on a related
     *                                       record; or null for a report that reads the period itself (range()).
     * @param  string  $name  The filter's name, kept where a report's links or tests already use one.
     */
    public static function make(string|Closure|null $column, string $name = self::NAME): DateRangeFilter
    {
        return DateRangeFilter::make($name)
            ->label(__('support::report-pdf.period.label'))
            ->format(static::FORMAT)
            ->rangeSeparator(static::SEPARATOR)
            ->alwaysShowCalendar()
            ->modifyQueryUsing(function (Builder $query, $startDate, $endDate) use ($column): Builder {
                if ($column === null || ! $startDate || ! $endDate) {
                    return $query;
                }

                return $column instanceof Closure
                    ? $column($query, $startDate, $endDate)
                    : $query->whereBetween($column, [$startDate, $endDate]);
            })
            ->indicateUsing(function (array $data) use ($name): ?string {
                $range = static::range($data, $name);

                return $range === null ? null : __('support::report-pdf.period.indicator', [
                    'from'  => $range[0]->translatedFormat('j M Y'),
                    'until' => $range[1]->translatedFormat('j M Y'),
                ]);
            });
    }

    /**
     * The chosen period, or null when none is set or it cannot be read.
     *
     * @param  array<string, mixed>|null  $data  The filter's state.
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public static function range(?array $data, string $name = self::NAME): ?array
    {
        $dates = explode(static::SEPARATOR, (string) ($data[$name] ?? ''));

        if (count($dates) !== 2) {
            return null;
        }

        try {
            $from = Carbon::createFromFormat(static::FORMAT, trim($dates[0]))->startOfDay();
            $until = Carbon::createFromFormat(static::FORMAT, trim($dates[1]))->endOfDay();
        } catch (Throwable) {
            return null;
        }

        return $from->greaterThan($until) ? [$until->startOfDay(), $from->endOfDay()] : [$from, $until];
    }

    /**
     * The filter state for a period, for tests and links.
     *
     * @return array<string, string>
     */
    public static function state(Carbon $from, Carbon $until, string $name = self::NAME): array
    {
        return [$name => $from->format(static::FORMAT).static::SEPARATOR.$until->format(static::FORMAT)];
    }
}
