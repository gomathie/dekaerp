<?php

namespace Systems365\CustomerMessage\Services;

use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;

/**
 * A company's message settings row (the line added to every SMS). Safe to
 * run again. A company has no row until someone saves its settings, and
 * needs none to send.
 *
 * Superseded 2026-12-07 (user: merged into Contacts, every company): this
 * class also switched messages on and off per company. The switch is gone.
 */
class CompanyProvisioner
{
    public function provision(Company $company): CompanySetting
    {
        $setting = CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->firstOrNew(['company_id' => $company->getKey()]);

        $setting->save();

        return $setting;
    }
}
