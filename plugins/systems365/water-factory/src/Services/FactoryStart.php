<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * "Start water factory" on the company page: one step instead of three.
 * Blue Springs (2027-01-02) needed the module grant, then the factory
 * switch, then Setup. This does the same three through their own rules:
 * the grant through PluginEntitlementService (Super Admin only; it adds to
 * the company's grants and never removes one), the switch through
 * CompanyProvisioner::enable(), and the products through StarterCatalog.
 */
class FactoryStart
{
    public function start(Company $company): CompanySetting
    {
        $entitlements = app(PluginEntitlementService::class);

        // Asked first, so nobody else gets as far as the switch.
        $entitlements->assertCanMutate();

        $names = array_merge([WaterFactoryAccess::PLUGIN], CompanyProvisioner::REQUIRED_PLUGINS);

        $wanted = Plugin::query()
            ->whereIn('name', $names)
            ->where('is_installed', true)
            ->pluck('id', 'name');

        $missing = array_diff($names, $wanted->keys()->all());

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'water_factory' => __('water-factory::exceptions.needs-plugin', ['plugin' => implode(', ', $missing)]),
            ]);
        }

        return DB::transaction(function () use ($company, $entitlements, $wanted): CompanySetting {
            $granted = DB::table('company_plugin')
                ->where('company_id', $company->getKey())
                ->pluck('plugin_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $entitlements->syncForCompany($company, array_values(array_unique(array_merge($granted, $wanted->values()->map(fn ($id): int => (int) $id)->all()))));

            WaterFactoryAccess::flush();

            $setting = app(CompanyProvisioner::class)->enable($company);

            app(StarterCatalog::class)->ensure($company);

            return $setting;
        });
    }
}
