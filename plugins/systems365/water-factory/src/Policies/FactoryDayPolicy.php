<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/** The factory day (plan 13 §6.6). FactoryDays repeats every check. */
class FactoryDayPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId !== null
            && WaterFactoryAccess::enabledFor($companyId)
            && CompanySetting::forCompany($companyId)->uses(FactoryDays::PART)
            && $user->can('view_any_water_factory_day');
    }

    public function view(User $user, FactoryDay $day): bool
    {
        return WaterFactoryAccess::enabledFor($day->company_id) && $user->can('view_water_factory_day');
    }

    public function close(User $user): bool
    {
        return $this->viewAny($user) && $user->can(FactoryDays::PERMISSION_CLOSE);
    }
}
