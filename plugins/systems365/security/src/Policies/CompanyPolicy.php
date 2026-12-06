<?php

namespace Systems365\Security\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\Company;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;

class CompanyPolicy
{
    use HandlesAuthorization;

    public function __construct(protected MultiCompanyAdminService $administration) {}

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_security_company');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Company $company): bool
    {
        return $user->can('view_security_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_security_company');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Company $company): bool
    {
        return $user->can('update_security_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Company $company): bool
    {
        return $user->can('delete_security_company')
            && ($user->isSuperAdmin() || $this->administration->isCompanyAssigned($user, $company->getKey()));
    }
}
