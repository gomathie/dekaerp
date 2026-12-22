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

    /**
     * Sachet water chosen as the company's business type (plan 13 GF-13,
     * D-GF-17). Switches the workspace on with the parts it already has
     * (the column defaults are plan 11's standard flow, so a first switch
     * gets the standard flow, and a company that chose its parts earlier
     * keeps them). Never grants the module: a plan without Water factory is
     * refused before this runs. Never touches role templates either: they
     * got their factory permissions on the plugin's first install, and
     * granting again would undo a removal on the Roles screen.
     *
     * The settings page permission is required here too, because enable()
     * itself checks nobody and Manufacturing's own permission says nothing
     * about the factory.
     */
    public function enableForBusinessType(Company $company): CompanySetting
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $company->id);

        $user = Auth::guard('web')->user();

        if (! $user || ! $user->can('page_water_factory_manage_settings')) {
            throw ValidationException::withMessages([
                'water_factory' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        return $this->enable($company);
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
