<?php

namespace Systems365\Procedure\Policies;

use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Screens ask this; ProceduresAccess is the rule. A record is judged in its
 * own company, never the session's. The super-admin Gate::before skips
 * policies, so ProcedureWriter (and every later service) repeats the check.
 */
class ProcedurePolicy
{
    public function viewAny(User $user): bool
    {
        return ProceduresAccess::mayRead($user, ProceduresAccess::currentCompanyId());
    }

    /**
     * Readers see only a published procedure (D-SOP-4); a draft or an
     * archived one only to its editors, so a reader opening a draft by URL is
     * refused (plan 14 Review Focus 2).
     */
    public function view(User $user, Procedure $procedure): bool
    {
        $companyId = (int) $procedure->company_id;

        if (! ProceduresAccess::mayRead($user, $companyId)) {
            return false;
        }

        return $procedure->isPublished() || ProceduresAccess::mayEdit($user, $companyId);
    }

    public function create(User $user): bool
    {
        return ProceduresAccess::mayCreate($user, ProceduresAccess::currentCompanyId());
    }

    public function update(User $user, Procedure $procedure): bool
    {
        return ProceduresAccess::mayEdit($user, (int) $procedure->company_id);
    }

    public function delete(User $user, Procedure $procedure): bool
    {
        return ProceduresAccess::mayDelete($user, (int) $procedure->company_id);
    }

    public function publish(User $user, Procedure $procedure): bool
    {
        return ProceduresAccess::mayPublish($user, (int) $procedure->company_id);
    }
}
