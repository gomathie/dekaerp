<?php

namespace Systems365\Product\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Product\Models\Packaging;
use Systems365\Product\Policies\Concerns\ChecksProductsEntitlement;
use Systems365\Security\Models\User;

class PackagingPolicy
{
    use ChecksProductsEntitlement;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_product_packaging');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Packaging $packaging): bool
    {
        return $user->can('view_product_packaging');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_product_packaging');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Packaging $packaging): bool
    {
        return $user->can('update_product_packaging');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Packaging $packaging): bool
    {
        return $user->can('delete_product_packaging');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_product_packaging');
    }
}
