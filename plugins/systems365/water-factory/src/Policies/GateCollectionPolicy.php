<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/** Security's gate money (plan 13 §6.5). GateCollections repeats every check. */
class GateCollectionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses(GateCollections::PART)
            && $user->can('view_any_water_factory_gate::collection');
    }

    public function view(User $user, GateCollection $collection): bool
    {
        return WaterFactoryAccess::enabledFor($collection->company_id) && $user->can('view_water_factory_gate::collection');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->can(GateCollections::PERMISSION_RECORD);
    }

    public function handover(User $user): bool
    {
        return $this->viewAny($user) && $user->can(GateCollections::PERMISSION_HANDOVER);
    }

    public function recordForOthers(User $user): bool
    {
        return $this->viewAny($user) && $user->can(GateCollections::PERMISSION_FOR_OTHERS);
    }
}
