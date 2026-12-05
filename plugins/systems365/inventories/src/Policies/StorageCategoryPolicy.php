<?php

namespace Systems365\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Inventory\Models\StorageCategory;
use Systems365\Security\Models\User;

class StorageCategoryPolicy
{
    use Concerns\ChecksInventoryEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_inventory_storage::category');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, StorageCategory $storageCategory): bool
    {
        return $user->can('view_inventory_storage::category');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_inventory_storage::category');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, StorageCategory $storageCategory): bool
    {
        return $user->can('update_inventory_storage::category');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, StorageCategory $storageCategory): bool
    {
        return $user->can('delete_inventory_storage::category');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_inventory_storage::category');
    }
}
