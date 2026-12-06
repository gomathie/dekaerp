<?php

namespace Systems365\Project\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Project\Models\Timesheet;
use Systems365\Security\Models\User;
use Systems365\Security\Traits\HasScopedPermissions;

class TimesheetPolicy
{
    use Concerns\ChecksProjectEntitlement, HandlesAuthorization, HasScopedPermissions;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_project_timesheet');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_project_timesheet');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Timesheet $timesheet): bool
    {
        if (! $user->can('update_project_timesheet')) {
            return false;
        }

        return $this->hasAccess($user, $timesheet, 'users');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Timesheet $timesheet): bool
    {
        if (! $user->can('delete_project_timesheet')) {
            return false;
        }

        return $this->hasAccess($user, $timesheet, 'users');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_project_timesheet');
    }
}
