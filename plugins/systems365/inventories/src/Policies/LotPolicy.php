<?php

namespace Systems365\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Inventory\Models\Lot;
use Systems365\Security\Models\User;

class LotPolicy
{
    use Concerns\ChecksInventoryEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_inventory_lot');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Lot $lot): bool
    {
        return $user->can('view_inventory_lot');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_inventory_lot');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Lot $lot): bool
    {
        return $user->can('update_inventory_lot');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Lot $lot): bool
    {
        return $user->can('delete_inventory_lot');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_inventory_lot');
    }

    public function release(User $user, Lot $lot): bool
    {
        return $user->can('release_inventory_lot');
    }
}
