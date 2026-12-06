<?php

namespace Systems365\Employee\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Employee\Models\EmployeeSkill;
use Systems365\Security\Models\User;

class EmployeeSkillPolicy
{
    use Concerns\ChecksEmployeeEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_employee_employee::skill');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmployeeSkill $employeeSkill): bool
    {
        return $user->can('view_employee_employee::skill');
    }
}
