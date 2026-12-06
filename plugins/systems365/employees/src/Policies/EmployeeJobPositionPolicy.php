<?php

namespace Systems365\Employee\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Employee\Models\EmployeeJobPosition;
use Systems365\Security\Models\User;

class EmployeeJobPositionPolicy
{
    use Concerns\ChecksEmployeeEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_employee_job::position');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmployeeJobPosition $employeeJobPosition): bool
    {
        return $user->can('view_employee_job::position');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_employee_job::position');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EmployeeJobPosition $employeeJobPosition): bool
    {
        return $user->can('update_employee_job::position');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmployeeJobPosition $employeeJobPosition): bool
    {
        return $user->can('delete_employee_job::position');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_employee_job::position');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, EmployeeJobPosition $employeeJobPosition): bool
    {
        return $user->can('force_delete_employee_job::position');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_employee_job::position');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, EmployeeJobPosition $employeeJobPosition): bool
    {
        return $user->can('restore_employee_job::position');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_employee_job::position');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_employee_job::position');
    }
}
