<?php

namespace Systems365\Product\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Plan 11: a price list either moves every product's sale price by a
 * percentage, or names a fixed price per product (with volume tiers).
 */
enum PriceListKind: string implements HasLabel
{
    case PERCENTAGE = 'percentage';

    case PER_ITEM = 'per_item';

    public function getLabel(): string
    {
        return match ($this) {
            self::PERCENTAGE => __('products::enums/price-list-kind.percentage'),
            self::PER_ITEM   => __('products::enums/price-list-kind.per-item'),
        };
    }
}
