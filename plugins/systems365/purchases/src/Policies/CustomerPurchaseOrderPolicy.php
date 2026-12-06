<?php

namespace Systems365\Purchase\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Purchase\Models\CustomerPurchaseOrder;
use Systems365\Purchase\Policies\Concerns\ChecksPurchasesEntitlement;
use Systems365\Website\Models\Partner;

class CustomerPurchaseOrderPolicy
{
    use ChecksPurchasesEntitlement;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(Partner $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(Partner $user, CustomerPurchaseOrder $purchaseOrder): bool
    {
        return $user->id === $purchaseOrder->partner_id;
    }
}
