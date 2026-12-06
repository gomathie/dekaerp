<?php

namespace Systems365\Account\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Account\Models\Payment;
use Systems365\Security\Models\User;

class PaymentPolicy
{
    use Concerns\ChecksAccountEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_account_payment');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $user->can('view_account_payment');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_account_payment');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Payment $payment): bool
    {
        return $user->can('update_account_payment');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Payment $payment): bool
    {
        // UF-038: only a draft payment; Payment::isDeletable() is the one rule.
        return $user->can('delete_account_payment') && $payment->isDeletable();
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_account_payment');
    }
}
