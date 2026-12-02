<?php

namespace Webkul\Support\Filament;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Currency;

/**
 * Shared currency rules for dashboard figures. SQL identifiers passed here
 * are fixed by the calling widget; document values remain query bindings.
 */
class DashboardCurrency
{
    public static function joinCompany(Builder|QueryBuilder $query, string $documentTable): Builder|QueryBuilder
    {
        return $query->join('companies as dashboard_currency_companies', 'dashboard_currency_companies.id', '=', $documentTable.'.company_id');
    }

    public static function companyAmountSql(string $documentTable, string $amountColumn, string $rateColumn = 'currency_rate'): string
    {
        $amount = $documentTable.'.'.$amountColumn;
        $rate = $documentTable.'.'.$rateColumn;

        return 'CASE WHEN '.static::hasUsableRateSql($documentTable, $rateColumn)." THEN CASE WHEN {$documentTable}.currency_id = dashboard_currency_companies.currency_id THEN {$amount} ELSE {$amount} / {$rate} END ELSE NULL END";
    }

    public static function storedCompanyAmountSql(string $documentTable, string $amountColumn, string $rateColumn = 'currency_rate'): string
    {
        return 'CASE WHEN '.static::hasUsableRateSql($documentTable, $rateColumn).' THEN '.$documentTable.'.'.$amountColumn.' ELSE NULL END';
    }

    public static function hasUsableRateSql(string $documentTable, string $rateColumn = 'currency_rate'): string
    {
        return "({$documentTable}.currency_id = dashboard_currency_companies.currency_id OR {$documentTable}.{$rateColumn} > 0)";
    }

    public static function rateIsMissingSql(string $documentTable, string $rateColumn = 'currency_rate'): string
    {
        $rate = $documentTable.'.'.$rateColumn;

        return "NOT ".static::hasUsableRateSql($documentTable, $rateColumn);
    }

    public static function whereRateIsUsable(Builder $query, string $documentTable, string $rateColumn = 'currency_rate'): Builder
    {
        static::joinCompany($query, $documentTable);

        return $query->whereRaw(static::hasUsableRateSql($documentTable, $rateColumn));
    }

    /**
     * @return list<string>
     */
    public static function missingRateCurrencies(Builder $query, string $documentTable, string $rateColumn = 'currency_rate'): array
    {
        $query = clone $query;
        $base = $query->toBase();

        static::joinCompany($base, $documentTable);

        return $base
            ->join('currencies as dashboard_missing_rate_currencies', 'dashboard_missing_rate_currencies.id', '=', $documentTable.'.currency_id')
            ->whereRaw(static::rateIsMissingSql($documentTable, $rateColumn))
            ->select('dashboard_missing_rate_currencies.name')
            ->distinct()
            ->orderBy('dashboard_missing_rate_currencies.name')
            ->pluck('dashboard_missing_rate_currencies.name')
            ->all();
    }

    /**
     * The current company-currency to USD estimate rate, or null when no
     * latest usable rate exists. The caller must keep this display-only.
     */
    public static function latestUsdRate(): ?float
    {
        $company = current_company();
        $companyCurrency = $company?->currency;
        $usd = Currency::findByCode('USD');

        if (! $company || ! $companyCurrency || ! $usd) {
            return null;
        }

        if ((int) $companyCurrency->getKey() === (int) $usd->getKey()) {
            return 1.0;
        }

        if (! $companyCurrency->canConvertTo($usd, $company, now()->toDateString())) {
            return null;
        }

        $rate = (float) $companyCurrency->getConversionRate($companyCurrency, $usd, $company, now()->toDateString());

        return $rate > 0 ? $rate : null;
    }

    public static function displayCurrencyName(array $filters): ?string
    {
        return ($filters['show_usd'] ?? false) ? 'USD' : current_company()?->currency?->name;
    }

    public static function estimateLabel(array $filters): ?string
    {
        if (! ($filters['show_usd'] ?? false)) {
            return null;
        }

        $company = current_company();

        if ((int) $company?->currency_id === (int) Currency::findByCode('USD')?->getKey()) {
            return null;
        }

        return __('support::filament/dashboard.estimate-rate');
    }

    /**
     * @param  list<string>  $currencies
     */
    public static function missingRateWarning(array $currencies): ?string
    {
        if ($currencies === []) {
            return null;
        }

        return '⚠ '.__('support::filament/dashboard.missing-rate', ['currencies' => implode(', ', $currencies)]);
    }
}
