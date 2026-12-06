<?php

namespace Systems365\Accounting\Filament\Clusters\Reporting\Pages\Concerns;

use Systems365\Accounting\Support\CompanyRateMap;
use Systems365\Support\Models\Company;

trait ShowsCurrencyNotice
{
    public function currencyNotice(): ?array
    {
        $rateMap = CompanyRateMap::make();

        if ($rateMap->isMonoCurrency() && ! $rateMap->hasMissingRates()) {
            return null;
        }

        $currency = $rateMap->presentationCurrency();

        return [
            'consolidated'      => ! $rateMap->isMonoCurrency(),
            'company_count'     => count($rateMap->companyIds()),
            'currency'          => $currency?->name ?? $currency?->code ?? '—',
            'missing_rates'     => $rateMap->hasMissingRates(),
            'missing_companies' => Company::query()
                ->whereIn('id', $rateMap->missingRateCompanyIds())
                ->pluck('name')
                ->all(),
        ];
    }
}
