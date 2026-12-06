<?php

namespace Systems365\Support\Filament\Tables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Rows of one "month" group (key "2026-06") in a report grouped by a date
 * column. Filament scopes a group's subtotal with `column = key` by default,
 * which PostgreSQL refuses for a timestamp ("invalid input syntax for type
 * timestamp", Sentry DEKAERP-2G). A blank key is the group of rows without a
 * date. Any other key that is not a month matches nothing, so a tampered
 * request cannot widen the subtotal.
 */
class MonthGroup
{
    public static function scope(Builder $query, string $column, ?string $key): Builder
    {
        if (blank($key)) {
            return $query->whereNull($column);
        }

        if (! preg_match('/^\d{4}-\d{2}$/', $key)) {
            return $query->whereRaw('1 = 0');
        }

        $start = Carbon::createFromFormat('Y-m-d H:i:s', $key.'-01 00:00:00');

        return $query
            ->where($column, '>=', $start)
            ->where($column, '<', $start->copy()->addMonth());
    }
}
