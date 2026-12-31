<?php

namespace Systems365\Project\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Project\Models\Timesheet;
use Systems365\Security\Models\User;
use Systems365\Security\Traits\HasScopedPermissions;

/**
 * UF-050c (upstream #1903): these names are the ones Shield generates for the
 * Timesheets plugin's resource (`<affix>_timesheet_timesheet`). They used to be
 * `<affix>_project_timesheet`, which no resource generates, so a task's
 * Timesheets tab answered 403 for everyone. Without the Timesheets plugin the
 * names do not exist and the tab stays closed (fail closed).
 */
class TimesheetPolicy
{
    use Concerns\ChecksProjectEntitlement, HandlesAuthorization, HasScopedPermissions;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_timesheet_timesheet');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_timesheet_timesheet');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Timesheet $timesheet): bool
    {
        if (! $user->can('update_timesheet_timesheet')) {
            return false;
        }

        return $this->hasAccess($user, $timesheet, 'users');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Timesheet $timesheet): bool
    {
        if (! $user->can('delete_timesheet_timesheet')) {
            return false;
        }

        return $this->hasAccess($user, $timesheet, 'users');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_timesheet_timesheet');
    }
}
