<?php

namespace Systems365\Invoice\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Invoice\Models\PaymentTerm;
use Systems365\Security\Models\User;

class PaymentTermPolicy
{
    use Concerns\ChecksInvoiceEntitlement, HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_invoice_payment::term');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->can('view_invoice_payment::term');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_invoice_payment::term');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->can('update_invoice_payment::term');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->can('delete_invoice_payment::term');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_invoice_payment::term');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->can('force_delete_invoice_payment::term');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_invoice_payment::term');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, PaymentTerm $paymentTerm): bool
    {
        return $user->can('restore_invoice_payment::term');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_invoice_payment::term');
    }
}
