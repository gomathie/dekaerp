<?php

namespace Systems365\Product\Services;

use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\UOM;

/**
 * Plan 12 PL-D2: the one place a sales line's starting price is decided.
 *
 * Order (PL-D3): a typed price wins; else the customer's price list in the
 * document's company; else the product's sale price (cost when it has none),
 * converted to the document currency as the invoice form always has.
 *
 * It writes nothing and never reads the request. Every read is filtered by
 * the document's company explicitly, past the global scopes: a form, an API
 * call or a job can run under another company's session, and the
 * super-admin Gate::before skips policies, so the company filter here is the
 * boundary (PL-D1).
 */
class PriceResolver
{
    /** @var array<string, PriceList|null> */
    private array $lists = [];

    public function resolve(
        Product $product,
        float $quantity,
        ?int $uomId,
        int $companyId,
        int $currencyId,
        ?int $customerId,
        ?float $typedPrice = null,
        ?string $date = null,
    ): ResolvedPrice {
        if ($typedPrice !== null) {
            return new ResolvedPrice($typedPrice, ResolvedPrice::SOURCE_TYPED);
        }

        $unitsPerLineUnit = $this->unitsPerLineUnit($product, $uomId);
        $list = $this->customerList($companyId, $customerId);
        $reason = null;

        if ($list?->kind === PriceListKind::PER_ITEM) {
            /*
             * PL-D5 / PL-Q2 (a): a per-product price is used only in its own
             * currency. A USD list price is never turned into GHS at a rate
             * nobody chose; the line falls back to the product price and says
             * why.
             */
            if ((int) $list->currency_id !== $currencyId) {
                $reason = ResolvedPrice::REASON_OTHER_CURRENCY;
            } elseif ($item = $this->tier($list, $product, $quantity * $unitsPerLineUnit)) {
                return new ResolvedPrice(
                    $this->roundTo($currencyId, (float) $item->fixed_price * $unitsPerLineUnit),
                    ResolvedPrice::SOURCE_PRICE_LIST,
                    $list->getKey(),
                );
            }
        }

        [$price, $rateMissing] = $this->productPrice($product, $unitsPerLineUnit, $companyId, $currencyId, $date);

        if ($list?->kind === PriceListKind::PERCENTAGE) {
            return new ResolvedPrice(
                $this->roundTo($currencyId, $price * (1 + (float) $list->percentage / 100)),
                ResolvedPrice::SOURCE_PRICE_LIST,
                $list->getKey(),
                rateMissing: $rateMissing,
            );
        }

        return new ResolvedPrice($price, ResolvedPrice::SOURCE_PRODUCT, null, $reason, $rateMissing);
    }

    /**
     * The customer's active list in this company, or null. A list of another
     * company, archived or switched off is ignored, whoever is acting.
     */
    public function customerList(int $companyId, ?int $customerId): ?PriceList
    {
        if (! $customerId) {
            return null;
        }

        $key = $companyId.':'.$customerId;

        if (array_key_exists($key, $this->lists)) {
            return $this->lists[$key];
        }

        $listId = CustomerPriceList::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('partner_id', $customerId)
            ->value('price_list_id');

        return $this->lists[$key] = $listId
            ? PriceList::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->find($listId)
            : null;
    }

    /**
     * The row with the highest minimum quantity the line reaches, counted in
     * the product's own unit.
     */
    private function tier(PriceList $list, Product $product, float $productQuantity): ?PriceListItem
    {
        return PriceListItem::withoutGlobalScopes()
            ->where('price_list_id', $list->getKey())
            ->where('company_id', $list->company_id)
            ->where('product_id', $product->getKey())
            ->where('min_quantity', '<=', $productQuantity + 0.00001)
            ->orderByDesc('min_quantity')
            ->first();
    }

    /**
     * The product's sale price for one line unit, in the document currency.
     * Same rule as the invoice form: sale price else cost, times the unit
     * factor, converted only when a rate exists (no rate: unconverted, and
     * the caller warns; never a silent 1:1).
     *
     * @return array{0: float, 1: bool}
     */
    private function productPrice(Product $product, float $unitsPerLineUnit, int $companyId, int $currencyId, ?string $date): array
    {
        $price = (float) ($product->price ?? $product->cost) * $unitsPerLineUnit;

        $company = Company::withoutGlobalScopes()->find($companyId);
        $currency = Currency::find($currencyId);

        if (! $company?->currency || ! $currency || (int) $company->currency_id === $currencyId) {
            return [$price, false];
        }

        if (! $company->currency->canConvertTo($currency, $company, $date)) {
            return [$price, true];
        }

        return [$company->currency->convert($price, $currency, $company, $date), false];
    }

    /**
     * PL-D10: a list price is rounded to the document currency's precision
     * and never below 0 (a markdown over 100% gives 0, not a refund).
     */
    private function roundTo(int $currencyId, float $amount): float
    {
        $amount = max(0.0, $amount);
        $currency = Currency::find($currencyId);

        return $currency && (float) $currency->rounding > 0 ? $currency->round($amount) : round($amount, 2);
    }

    private function unitsPerLineUnit(Product $product, ?int $uomId): float
    {
        if (! $uomId || ! $product->uom || (int) $product->uom_id === $uomId) {
            return 1.0;
        }

        $uom = UOM::find($uomId);

        return $uom ? (float) $uom->computeQuantity(1, $product->uom, false) : 1.0;
    }
}
