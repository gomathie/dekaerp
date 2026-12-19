<?php

namespace Systems365\PlatformBilling\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

/**
 * Says under a billing list's title which company it shows (U139,
 * 2026-12-19). The lists follow the company switcher, as every tenant record
 * does, so on one company they were empty and read as "nobody subscribed".
 * The list itself is not widened: one company at a time is the rule
 * (2026-11-09), and All companies stays the person's own choice.
 */
trait NamesTheCompanyShown
{
    public function getSubheading(): string|Htmlable|null
    {
        $context = app(CompanyContext::class);

        if ($context->allCompaniesActive()) {
            return null;
        }

        $names = Company::withoutGlobalScopes()
            ->whereKey($context->activeIds())
            ->orderBy('name')
            ->pluck('name')
            ->join(', ');

        if ($names === '') {
            return null;
        }

        // Only someone the switcher offers All companies to is told to use it.
        return __($context->seesAllCompanies()
            ? 'platform-billing::filament/billing.showing.one-of-all'
            : 'platform-billing::filament/billing.showing.only', [
                'companies' => $names,
                'all'       => __('support::company-switcher.all_companies'),
            ]);
    }
}
