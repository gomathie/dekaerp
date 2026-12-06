<?php

namespace Systems365\Support\Filament;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Systems365\Support\Models\Currency;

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

    public static function companyAmountSql(string $documentTable, string $amountColumn, string $rateColumn = 'currency_rate', ?string $amountTable = null): string
    {
        $amount = ($amountTable ?? $documentTable).'.'.$amountColumn;
        $rate = $documentTable.'.'.$rateColumn;

        return 'CASE WHEN '.static::hasUsableRateSql($documentTable, $rateColumn)." THEN CASE WHEN {$documentTable}.currency_id IS NULL OR {$documentTable}.currency_id = dashboard_currency_companies.currency_id THEN {$amount} ELSE {$amount} / {$rate} END ELSE NULL END";
    }

    public static function storedCompanyAmountSql(string $documentTable, string $amountColumn, string $rateColumn = 'currency_rate'): string
    {
        return 'CASE WHEN '.static::hasUsableRateSql($documentTable, $rateColumn).' THEN '.$documentTable.'.'.$amountColumn.' ELSE NULL END';
    }

    public static function hasUsableRateSql(string $documentTable, string $rateColumn = 'currency_rate'): string
    {
        // Legacy moves without currency_id predate currency-aware totals and store amounts in company currency.
        return "({$documentTable}.currency_id IS NULL OR {$documentTable}.currency_id = dashboard_currency_companies.currency_id OR COALESCE({$documentTable}.{$rateColumn}, 0) > 0)";
    }

    public static function rateIsMissingSql(string $documentTable, string $rateColumn = 'currency_rate'): string
    {
        return "({$documentTable}.currency_id IS NOT NULL AND {$documentTable}.currency_id <> dashboard_currency_companies.currency_id AND COALESCE({$documentTable}.{$rateColumn}, 0) <= 0)";
    }

    public static function whereRateIsUsable(Builder $query, string $documentTable, string $rateColumn = 'currency_rate'): Builder
    {
        static::joinCompany($query, $documentTable);

        // Historical company totals rely on the stored document rate; a missing foreign rate must be excluded instead of silently treating foreign units as base units.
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

    public static function displayAmount(float $amount, array $filters): ?float
    {
        if (! ($filters['show_usd'] ?? false)) {
            return $amount;
        }

        $rate = static::latestUsdRate();

        return $rate === null ? null : $amount * $rate;
    }

    public static function displayMoney(float $amount, array $filters): string
    {
        $displayAmount = static::displayAmount($amount, $filters);

        return $displayAmount === null
            ? '—'
            : compact_money($displayAmount, static::displayCurrencyName($filters));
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

    public static function unavailableEstimateWarning(array $filters): ?string
    {
        return ($filters['show_usd'] ?? false) && static::latestUsdRate() === null
            ? static::missingRateWarning(['USD'])
            : null;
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
