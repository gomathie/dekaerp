<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/** Gate sales show only where the company uses them (plan 13 GF-1). */
class GateSalePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses('gate_sales')
            && $user->can('view_any_water_factory_gate::sale');
    }

    public function view(User $user, GateSale $sale): bool
    {
        return WaterFactoryAccess::enabledFor($sale->company_id) && $user->can('view_water_factory_gate::sale');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can('create_water_factory_gate::sale');
    }

    public function load(User $user, GateSale $sale): bool
    {
        return WaterFactoryAccess::enabledFor($sale->company_id) && $user->can('load_water_factory_gate::sale');
    }
}
