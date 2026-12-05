<?php

namespace Systems365\CustomerMessage\Services;

use Illuminate\Support\Facades\Auth;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;

/**
 * Turns customer messages on or off for one company. Safe to run again.
 * A company has no row until someone opens its settings: no row reads off.
 */
class CompanyProvisioner
{
    public function provision(Company $company): CompanySetting
    {
        $setting = CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->firstOrNew(['company_id' => $company->getKey()]);

        $setting->save();

        CustomerMessageAccess::flush();

        return $setting;
    }

    public function enable(Company $company): CompanySetting
    {
        $setting = $this->provision($company);

        if (! $setting->is_enabled) {
            $setting->forceFill([
                'is_enabled'    => true,
                'enabled_at'    => now(),
                'enabled_by_id' => Auth::id(),
                'disabled_at'   => null,
            ])->save();
        }

        CustomerMessageAccess::flush();

        return $setting->refresh();
    }

    public function disable(Company $company): CompanySetting
    {
        $setting = $this->provision($company);

        if ($setting->is_enabled) {
            $setting->forceFill([
                'is_enabled'  => false,
                'disabled_at' => now(),
            ])->save();
        }

        CustomerMessageAccess::flush();

        return $setting->refresh();
    }
}
