<?php

namespace Systems365\Support\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\Filters\Filter;

/**
 * `filter[search]` on an API list: one typed text, found in any of the named
 * columns (mobile app, 2026-12-20). A column of a relation is written
 * "partner.name" and is read through the relation, so its own scopes apply.
 *
 * The text is bound and its wildcards are escaped: "50%" finds "50%", not
 * everything that starts with 50.
 *
 * @implements Filter<Model>
 */
class TextSearchFilter implements Filter
{
    protected const MAX_LENGTH = 100;

    /** @var list<string> */
    protected array $columns;

    public function __construct(string ...$columns)
    {
        $this->columns = array_values($columns);
    }

    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        // The query builder splits a value at its commas; a name may hold one.
        $text = Str::limit(trim(implode(',', (array) $value)), self::MAX_LENGTH, '');

        if ($text === '') {
            return;
        }

        $pattern = '%'.addcslashes($text, '\\%_').'%';

        $query->where(function (Builder $query) use ($pattern): void {
            foreach ($this->columns as $column) {
                if (! str_contains($column, '.')) {
                    $query->orWhereLike($query->qualifyColumn($column), $pattern);

                    continue;
                }

                $query->orWhereHas(
                    Str::beforeLast($column, '.'),
                    fn (Builder $related) => $related->whereLike($related->qualifyColumn(Str::afterLast($column, '.')), $pattern),
                );
            }
        });
    }
}
