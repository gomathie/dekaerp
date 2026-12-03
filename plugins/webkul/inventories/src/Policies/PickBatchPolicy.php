<?php

namespace Webkul\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Webkul\Inventory\Enums\PickBatchState;
use Webkul\Inventory\Models\PickBatch;
use Webkul\Inventory\Services\PickBatches;
use Webkul\Security\Models\User;

class PickBatchPolicy
{
    use Concerns\ChecksInventoryEntitlement, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_inventory_pick::batch');
    }

    public function view(User $user, PickBatch $batch): bool
    {
        return $user->can('view_inventory_pick::batch');
    }

    public function create(User $user): bool
    {
        return $user->can('create_inventory_pick::batch');
    }

    public function update(User $user, PickBatch $batch): bool
    {
        return $batch->state === PickBatchState::DRAFT
            && $user->can('update_inventory_pick::batch');
    }

    /**
     * Starting a round is an edit. Validating it completes deliveries, so it
     * has its own permission. PickBatches::validate() checks it again.
     */
    public function validate(User $user, PickBatch $batch): bool
    {
        return $batch->state === PickBatchState::IN_PROGRESS
            && $user->can(PickBatches::PERMISSION_VALIDATE);
    }

    public function delete(User $user, PickBatch $batch): bool
    {
        return $batch->state === PickBatchState::DRAFT
            && $user->can('delete_inventory_pick::batch');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_inventory_pick::batch');
    }
}
