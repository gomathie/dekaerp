<?php

namespace Systems365\Purchase\Policies\Concerns;

use Illuminate\Database\Eloquent\Model;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Security\Models\User;

trait ChecksPurchasesEntitlement
{
    /**
     * Keep purchasing abilities available only to companies holding the purchases module.
     */
    public function before(User $user, string $ability, mixed $record = null): ?bool
    {
        if ($record instanceof Model && $record->getAttribute('company_id') !== null) {
            return PurchasesAccess::enabledForCompany((int) $record->getAttribute('company_id')) ? null : false;
        }

        return PurchasesAccess::enabledForCurrent() ? null : false;
    }
}
