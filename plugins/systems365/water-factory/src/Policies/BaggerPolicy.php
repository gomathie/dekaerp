<?php

namespace Systems365\WaterFactory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Baggers (plan 13 GF-2). The company switch plus the Shield permission,
 * as ShiftPolicy. Writes also pass BelongsToCompany's membership check,
 * so another company's bagger cannot be created or moved by id.
 */
class BaggerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('view_any_water_factory_bagger');
    }

    public function view(User $user, Bagger $bagger): bool
    {
        return WaterFactoryAccess::enabledFor($bagger->company_id) && $user->can('view_water_factory_bagger');
    }

    public function create(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('create_water_factory_bagger');
    }

    public function update(User $user, Bagger $bagger): bool
    {
        return WaterFactoryAccess::enabledFor($bagger->company_id) && $user->can('update_water_factory_bagger');
    }

    public function delete(User $user, Bagger $bagger): bool
    {
        return WaterFactoryAccess::enabledFor($bagger->company_id) && $user->can('delete_water_factory_bagger');
    }

    public function deleteAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('delete_water_factory_bagger');
    }

    public function restore(User $user, Bagger $bagger): bool
    {
        return WaterFactoryAccess::enabledFor($bagger->company_id) && $user->can('restore_water_factory_bagger');
    }

    public function restoreAny(User $user): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && $user->can('restore_water_factory_bagger');
    }

    /** Never: their register lines must keep pointing at them. */
    public function forceDelete(User $user, Bagger $bagger): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
