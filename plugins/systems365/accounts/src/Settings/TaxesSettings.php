<?php

namespace Systems365\Account\Settings;

use Spatie\LaravelSettings\Settings;
use Systems365\Account\Enums\TaxIncludeOverride;

class TaxesSettings extends Settings
{
    public int $account_sale_tax_id;

    public int $account_purchase_tax_id;

    public string $tax_calculation_rounding_method;

    public int $account_fiscal_country_id;

    public TaxIncludeOverride $account_price_include;

    public static function cacheKey(): string
    {
        return static::class.':'.(current_company_id() ?? 0);
    }

    public static function group(): string
    {
        return 'accounts_taxes';
    }
}
