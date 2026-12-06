<?php

namespace Systems365\Support\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Support\Models\Company;

class CompanyPolicy
{
    use HandlesAuthorization;

    public function __construct(protected MultiCompanyAdminService $administration) {}

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_support_company');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Company $company): bool
    {
        return $user->can('view_support_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_support_company');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Company $company): bool
    {
        return $user->can('update_support_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Company $company): bool
    {
        return $user->can('delete_support_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_support_company');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Company $company): bool
    {
        if ($user->isMultiCompanyAdmin()) {
            return false;
        }

        return $user->can('force_delete_support_company');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        if ($user->isMultiCompanyAdmin()) {
            return false;
        }

        return $user->can('force_delete_any_support_company');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Company $company): bool
    {
        return $user->can('restore_support_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_support_company');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_support_company');
    }
}
