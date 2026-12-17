<?php

namespace Systems365\Product\Support;

use Illuminate\Database\Eloquent\Model;
use Systems365\Product\Models\Product;
use Systems365\Product\Services\PriceResolver;
use Systems365\Product\Services\ResolvedPrice;
use Systems365\Support\Models\Currency;

/**
 * Plan 11: which list a document uses, and the line under the customer.
 * Forms call this; they do not look up a list themselves (PL-D2).
 */
class DocumentPriceList
{
    public static function idFor(?int $companyId, ?int $customerId): ?int
    {
        if (! $companyId || ! $customerId) {
            return null;
        }

        return app(PriceResolver::class)->customerList($companyId, $customerId)?->getKey();
    }

    /**
     * Read-only "Prices from" text. A per-item list in another currency is
     * named with the reason it was not used (PL-D5 / PL-Q2).
     */
    public static function caption(?int $companyId, ?int $customerId, ?int $currencyId): ?string
    {
        $list = ($companyId && $customerId)
            ? app(PriceResolver::class)->customerList($companyId, $customerId)
            : null;

        if (! $list) {
            return null;
        }

        $currency = $currencyId ? Currency::query()->find($currencyId) : null;
        $listCurrency = $list->currency?->name ?? (string) $list->currency_id;

        if ($list->kind?->value === 'per_item' && $currencyId && (int) $list->currency_id !== (int) $currencyId) {
            return __('products::filament/resources/price-list.prices-from-other-currency', [
                'list'              => $list->name,
                'list_currency'     => $listCurrency,
                'document_currency' => $currency?->name ?? (string) $currencyId,
            ]);
        }

        return __('products::filament/resources/price-list.prices-from', [
            'list'     => $list->name,
            'currency' => $listCurrency,
        ]);
    }

    /**
     * Stamp the customer's list on the document. Never fillable: a request
     * must not name another company's list (PL-D8).
     */
    public static function remember(Model $record): void
    {
        $record->forceFill([
            'price_list_id' => static::idFor(
                $record->company_id ? (int) $record->company_id : null,
                $record->partner_id ? (int) $record->partner_id : null,
            ),
        ])->saveQuietly();
    }

    public static function fromPriceList(ResolvedPrice $price): bool
    {
        return $price->fromPriceList();
    }

    /**
     * API lines that omit a price take the resolver price (plan 11 PL-7).
     * A sent price, including 0, is kept (PL-D3).
     *
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    public static function fillMissingLinePrice(array $line, int $companyId, int $currencyId, ?int $customerId, string $quantityKey, string $uomKey): array
    {
        if (array_key_exists('price_unit', $line) && $line['price_unit'] !== null && $line['price_unit'] !== '') {
            return $line;
        }

        // An existing line keeps its stored price: an update that leaves
        // price_unit out must not re-price a negotiated line (review
        // 2026-12-16).
        if (filled($line['id'] ?? null)) {
            return $line;
        }

        // Only the document's own company's products, or shared ones, are
        // priced; another company's product id gets no price here (review
        // 2026-12-16).
        $product = Product::withoutGlobalScopes()
            ->whereKey($line['product_id'] ?? 0)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->whereNull('deleted_at')
            ->first();

        if (! $product) {
            return $line;
        }

        $line['price_unit'] = app(PriceResolver::class)->resolve(
            $product,
            (float) ($line[$quantityKey] ?? 1),
            filled($line[$uomKey] ?? null) ? (int) $line[$uomKey] : $product->uom_id,
            $companyId,
            $currencyId,
            $customerId,
        )->price;

        return $line;
    }
}
