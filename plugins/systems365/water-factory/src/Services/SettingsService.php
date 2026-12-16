<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Company factory defaults: lot prefix, shift names, QC checklist.
 * Stored on water_factory_company_settings, never the fallback settings store.
 */
class SettingsService
{
    /**
     * @param  array{lot_prefix?: string, shift_names?: array<int, string>, checklist_items?: array<int, string>}  $data
     */
    public function save(Company $company, array $data): CompanySetting
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $company->id);

        if (! app(CompanyContext::class)->mayWriteTo($company->id)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can('page_water_factory_manage_settings')) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        $setting = CompanySetting::forCompany($company->id);
        $setting->company_id = $company->id;

        $prefix = strtoupper(trim((string) ($data['lot_prefix'] ?? $setting->lot_prefix ?? 'WF')));

        if ($prefix === '' || strlen($prefix) > 20) {
            throw ValidationException::withMessages([
                'lot_prefix' => __('water-factory::exceptions.lot-prefix'),
            ]);
        }

        $shifts = $this->cleanList($data['shift_names'] ?? $setting->shiftNames());
        $checks = $this->cleanList($data['checklist_items'] ?? $setting->checklistItems());

        if ($shifts === [] || $checks === []) {
            throw ValidationException::withMessages([
                'settings' => __('water-factory::exceptions.settings-required'),
            ]);
        }

        $setting->forceFill([
            'lot_prefix'      => $prefix,
            'shift_names'     => $shifts,
            'checklist_items' => $checks,
        ])->save();

        return $setting->refresh();
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    protected function cleanList(array $values): array
    {
        return array_values(array_filter(array_map(
            fn ($value): string => trim((string) $value),
            $values
        )));
    }
}
