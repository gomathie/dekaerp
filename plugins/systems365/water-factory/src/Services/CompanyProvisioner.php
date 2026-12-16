<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Switches the water factory workspace on or off for one company.
 *
 * The grant alone is not enough: Manufacturing, Inventory, Logistics, Fleet,
 * Sales and Accounts must also be granted, and Logistics must already be on
 * for that company. Otherwise the workspace screens would open onto modules
 * the company cannot use.
 */
class CompanyProvisioner
{
    /**
     * @var array<int, string>
     */
    public const REQUIRED_PLUGINS = [
        'manufacturing',
        'inventories',
        'logistics',
        'fleet',
        'sales',
        'accounts',
    ];

    public function enable(Company $company): CompanySetting
    {
        foreach (self::REQUIRED_PLUGINS as $plugin) {
            if (! PluginEntitlement::enabledForCompany($plugin, $company->id)) {
                throw ValidationException::withMessages([
                    'water_factory' => __('water-factory::exceptions.needs-plugin', ['plugin' => $plugin]),
                ]);
            }
        }

        if (! LogisticsAccess::enabledFor($company->id)) {
            throw ValidationException::withMessages([
                'water_factory' => __('water-factory::exceptions.needs-logistics'),
            ]);
        }

        $setting = CompanySetting::forCompany($company->id);

        $defaults = [
            'lot_prefix'      => $setting->lot_prefix ?: 'WF',
            'shift_names'     => $setting->shift_names ?: CompanySetting::DEFAULT_SHIFTS,
            'checklist_items' => $setting->checklist_items ?: CompanySetting::DEFAULT_CHECKLIST,
        ];

        if (! $setting->is_enabled) {
            $setting->forceFill(array_merge($defaults, [
                'is_enabled'    => true,
                'enabled_at'    => now(),
                'enabled_by_id' => Auth::id(),
                'disabled_at'   => null,
            ]))->save();
        } elseif (! $setting->exists) {
            $setting->forceFill($defaults)->save();
        } elseif (blank($setting->shift_names) || blank($setting->checklist_items)) {
            $setting->forceFill($defaults)->save();
        }

        WaterFactoryAccess::flush();

        return $setting;
    }

    public function disable(Company $company): CompanySetting
    {
        $setting = CompanySetting::forCompany($company->id);

        if ($setting->exists && $setting->is_enabled) {
            $setting->forceFill([
                'is_enabled'  => false,
                'disabled_at' => now(),
            ])->save();
        }

        WaterFactoryAccess::flush();

        return $setting;
    }
}
