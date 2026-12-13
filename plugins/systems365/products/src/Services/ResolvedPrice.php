<?php

namespace Systems365\Product\Services;

/**
 * Plan 12: a line's starting price and where it came from.
 *
 * `reason` says why the customer's list was not used when one exists
 * (`other_currency`); `rateMissing` is true when the product price could not
 * be converted to the document currency, so the form warns as it does today.
 */
final readonly class ResolvedPrice
{
    public const SOURCE_TYPED = 'typed';

    public const SOURCE_PRICE_LIST = 'price_list';

    public const SOURCE_PRODUCT = 'product';

    public const REASON_OTHER_CURRENCY = 'other_currency';

    public function __construct(
        public float $price,
        public string $source,
        public ?int $priceListId = null,
        public ?string $reason = null,
        public bool $rateMissing = false,
    ) {}

    public function fromPriceList(): bool
    {
        return $this->source === self::SOURCE_PRICE_LIST;
    }
}
