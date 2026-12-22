<?php

namespace Systems365\Manufacturing\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Manufacturing\Support\BusinessTypes;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

/**
 * The only way a company's business type is chosen (plan 13 GF-13).
 *
 * Every check is repeated here, not only on the page: a Livewire call can be
 * forged, and the super-admin Gate::before skips policies. Membership comes
 * first, because a role is true for every company id.
 */
class BusinessTypeChoice
{
    public const PERMISSION = 'page_manufacturing_manage_business_type';

    public function choose(Company $company, string $key): string
    {
        if (! app(CompanyContext::class)->mayWriteTo($company->id)) {
            throw ValidationException::withMessages([
                'business_type' => __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.other-company'),
            ]);
        }

        PluginEntitlement::assertForCompany('manufacturing', $company->id);

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can(self::PERMISSION)) {
            throw ValidationException::withMessages([
                'business_type' => __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.not-allowed'),
            ]);
        }

        if (! BusinessTypes::has($key)) {
            throw ValidationException::withMessages([
                'business_type' => __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.unknown'),
            ]);
        }

        // A type whose module the company's plan lacks is refused, never
        // granted here: only a Super Admin grants modules (syncGrants).
        if (! BusinessTypes::isAvailable($key, $company->id)) {
            throw ValidationException::withMessages([
                'business_type' => __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.not-in-plan'),
            ]);
        }

        BusinessTypes::apply($key, $company);

        return $key;
    }
}
