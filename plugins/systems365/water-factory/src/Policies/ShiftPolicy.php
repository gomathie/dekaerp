<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class ShiftPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('view_any_water_factory_shift');
    }

    public function view(User $user, Shift $shift): bool
    {
        return WaterFactoryAccess::enabledFor($shift->company_id) && $user->can('view_water_factory_shift');
    }

    public function create(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('create_water_factory_shift');
    }

    public function update(User $user, Shift $shift): bool
    {
        return WaterFactoryAccess::enabledFor($shift->company_id) && $user->can('update_water_factory_shift');
    }

    public function submit(User $user, Shift $shift): bool
    {
        return WaterFactoryAccess::enabledFor($shift->company_id) && $user->can('submit_water_factory_shift');
    }

    public function reverse(User $user, Shift $shift): bool
    {
        return WaterFactoryAccess::enabledFor($shift->company_id) && $user->can('reverse_water_factory_shift');
    }
}
