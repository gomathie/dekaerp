<?php

namespace Systems365\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Inventory\Models\MaterialRequest;
use Systems365\Inventory\Services\MaterialRequests;
use Systems365\Security\Models\User;

class MaterialRequestPolicy
{
    use Concerns\ChecksInventoryEntitlement, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_inventory_material::request');
    }

    public function view(User $user, MaterialRequest $request): bool
    {
        return $user->can('view_inventory_material::request');
    }

    public function create(User $user): bool
    {
        return $user->can('create_inventory_material::request');
    }

    public function update(User $user, MaterialRequest $request): bool
    {
        return $request->state === MaterialRequestState::DRAFT
            && $user->can('update_inventory_material::request');
    }

    /**
     * Approving moves stock into a transfer and can raise a purchase order.
     * It is separate from editing the request (I8-D1). The service checks it again.
     */
    public function approve(User $user, MaterialRequest $request): bool
    {
        return $request->state === MaterialRequestState::SUBMITTED
            && $user->can(MaterialRequests::PERMISSION_APPROVE);
    }

    public function delete(User $user, MaterialRequest $request): bool
    {
        return $request->state === MaterialRequestState::DRAFT
            && $user->can('delete_inventory_material::request');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_inventory_material::request');
    }
}
