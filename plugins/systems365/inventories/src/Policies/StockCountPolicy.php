<?php

namespace Systems365\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Inventory\Models\StockCount;
use Systems365\Security\Models\User;

class StockCountPolicy
{
    use Concerns\ChecksInventoryEntitlement, HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view_any_inventory_stock::count');
    }

    public function view(User $user, StockCount $count): bool
    {
        return $user->can('view_inventory_stock::count');
    }

    public function create(User $user): bool
    {
        return $user->can('create_inventory_stock::count');
    }

    /**
     * Counting is an update; an applied or cancelled count is history.
     */
    public function update(User $user, StockCount $count): bool
    {
        return ! in_array($count->state, [StockCountState::APPLIED, StockCountState::CANCELLED], true)
            && $user->can('update_inventory_stock::count');
    }

    /**
     * Separate from counting (I5-D3): applying changes stock and its value.
     * StockCounts::apply() checks the same rule again.
     */
    public function apply(User $user, StockCount $count): bool
    {
        return $user->can('apply_inventory_stock::count');
    }

    /**
     * Only a count nothing has happened to; an applied count stays as the
     * record of what was changed.
     */
    public function delete(User $user, StockCount $count): bool
    {
        return in_array($count->state, [StockCountState::DRAFT, StockCountState::CANCELLED], true)
            && $user->can('delete_inventory_stock::count');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_inventory_stock::count');
    }
}
