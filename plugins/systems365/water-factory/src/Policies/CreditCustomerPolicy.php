<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\WaterFactory\Models\CreditCustomer;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class CreditCustomerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('view_any_water_factory_credit::customer');
    }

    public function create(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('create_water_factory_credit::customer');
    }

    public function delete(User $user, CreditCustomer $row): bool
    {
        return WaterFactoryAccess::enabledFor($row->company_id) && $user->can('delete_water_factory_credit::customer');
    }
}
