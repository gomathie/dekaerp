<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class GateDriverPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('view_any_water_factory_gate::driver');
    }

    public function create(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('create_water_factory_gate::driver');
    }

    public function update(User $user, GateDriver $driver): bool
    {
        return WaterFactoryAccess::enabledFor($driver->company_id) && $user->can('update_water_factory_gate::driver');
    }

    public function delete(User $user, GateDriver $driver): bool
    {
        return WaterFactoryAccess::enabledFor($driver->company_id) && $user->can('delete_water_factory_gate::driver');
    }

    public function restore(User $user, GateDriver $driver): bool
    {
        return WaterFactoryAccess::enabledFor($driver->company_id) && $user->can('restore_water_factory_gate::driver');
    }
}
