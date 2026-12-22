<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/** The differences list (plan 13 §6.7). DifferenceDecisions repeats every check. */
class DifferencePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && WaterFactoryAccess::enabledFor($companyId)
            && $user->can('view_any_water_factory_difference');
    }

    public function view(User $user, Difference $difference): bool
    {
        return WaterFactoryAccess::enabledFor($difference->company_id) && $user->can('view_water_factory_difference');
    }

    public function decide(User $user, Difference $difference): bool
    {
        return $this->view($user, $difference) && $user->can(DifferenceDecisions::PERMISSION);
    }
}
