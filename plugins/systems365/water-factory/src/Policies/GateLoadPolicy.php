<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\GateSales;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Gate loads use the gate sale permissions (plan 13 §7): whoever sees gate
 * sales sees loads, the loader loads without invoice, the cashier makes the
 * invoice. The services repeat these checks (Gate::before skips policies).
 */
class GateLoadPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses('gate_sales')
            && ($user->can('view_any_water_factory_gate::sale') || $user->can(GateSales::PERMISSION_LOAD));
    }

    public function view(User $user, GateLoad $load): bool
    {
        return WaterFactoryAccess::enabledFor($load->company_id)
            && ($user->can('view_water_factory_gate::sale') || $user->can(GateSales::PERMISSION_LOAD));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can(GateSales::PERMISSION_LOAD);
    }

    public function invoice(User $user, GateLoad $load): bool
    {
        return WaterFactoryAccess::enabledFor($load->company_id) && $user->can(GateSales::PERMISSION_SELL);
    }
}
