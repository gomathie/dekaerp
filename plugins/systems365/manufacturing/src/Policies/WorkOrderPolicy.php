<?php

namespace Systems365\Manufacturing\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Manufacturing\Models\WorkOrder;
use Systems365\Security\Models\User;

class WorkOrderPolicy
{
    use Concerns\ChecksManufacturingEntitlement, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_manufacturing_work::order');
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('view_manufacturing_work::order');
    }

    public function create(User $user): bool
    {
        return $user->can('create_manufacturing_work::order');
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('update_manufacturing_work::order');
    }

    public function delete(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('delete_manufacturing_work::order');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_manufacturing_work::order');
    }
}
