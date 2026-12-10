<?php

namespace Systems365\Fleet\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Models\Company;

/**
 * Switches Fleet on or off for one company. Fleet needs no journals or
 * products, so there is nothing to prepare (plan VB10: an NGO with vehicles
 * only must not pass Logistics' accounting set-up). Safe to repeat.
 */
class CompanyProvisioner
{
    public function enable(Company $company): CompanySetting
    {
        $setting = CompanySetting::forCompany($company->id);

        if (! $setting->is_enabled) {
            $setting->forceFill([
                'is_enabled'    => true,
                'enabled_at'    => now(),
                'enabled_by_id' => Auth::id(),
                'disabled_at'   => null,
            ])->save();
        }

        FleetAccess::flush();

        return $setting;
    }

    /**
     * Hides Fleet for the company and blocks new records. Data is kept.
     */
    public function disable(Company $company): CompanySetting
    {
        // Logistics' trips use these vehicles and drivers, so Fleet stays on
        // while Logistics is on for the company (F0, same rule as unticking a
        // module another one needs). Read by table, not by class: Fleet is
        // sold without Logistics and must not name its classes.
        if (Schema::hasTable('logistics_company_settings')
            && DB::table('logistics_company_settings')->where('company_id', $company->id)->where('is_enabled', true)->exists()) {
            throw ValidationException::withMessages([
                'fleet' => __('fleet::exceptions.logistics-needs-fleet'),
            ]);
        }

        $setting = CompanySetting::forCompany($company->id);

        if ($setting->exists && $setting->is_enabled) {
            $setting->forceFill([
                'is_enabled'  => false,
                'disabled_at' => now(),
            ])->save();
        }

        FleetAccess::flush();

        return $setting;
    }
}
