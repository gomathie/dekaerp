<?php

namespace Systems365\Product\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\QueryBuilder\Filters\Filter;
use Systems365\Product\Models\Packaging;

/**
 * `filter[barcode]` on every product list: any app with a scanner (browser,
 * mobile, point of sale) asks "what is this code?" (owner, 2026-12-14).
 * Exact match on the product's own barcode or one of its packagings' (a box
 * of twelve has its own code). Both reads stay inside the caller's company
 * scopes, so another company's code finds nothing.
 *
 * One class for the Products and the Inventory lists (2026-12-20): with an
 * exact match of its own, Inventory's list did not find a scanned box.
 *
 * @implements Filter<Model>
 */
class BarcodeFilter implements Filter
{
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        $codes = array_values(array_filter((array) $value, fn (mixed $code): bool => is_string($code) && $code !== ''));

        $query->where(fn (Builder $query): Builder => $query
            ->whereIn('barcode', $codes)
            ->orWhereIn('id', Packaging::query()->whereIn('barcode', $codes)->select('product_id')));
    }
}
