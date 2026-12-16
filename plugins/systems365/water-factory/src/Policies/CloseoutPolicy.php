<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\WaterFactory\Models\Closeout;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class CloseoutPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('view_any_water_factory_closeout');
    }

    public function view(User $user, Closeout $closeout): bool
    {
        return WaterFactoryAccess::enabledFor($closeout->company_id) && $user->can('view_water_factory_closeout');
    }

    public function create(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('create_water_factory_closeout');
    }

    public function close(User $user, Closeout $closeout): bool
    {
        return WaterFactoryAccess::enabledFor($closeout->company_id) && $user->can('close_water_factory_closeout');
    }
}
