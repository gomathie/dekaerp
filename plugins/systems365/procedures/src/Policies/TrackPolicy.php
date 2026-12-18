<?php

namespace Systems365\Procedure\Policies;

use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Training tracks (plan 14 Task 8, D-SOP-14): one permission,
 * manage_procedure_track, in the record's own company (the current one for
 * a new track). Readers never use this resource: their tracks reach them in
 * the Library through Training::tracksFor(). Training repeats every check,
 * because the super-admin Gate::before skips this policy.
 */
class TrackPolicy
{
    public function viewAny(User $user): bool
    {
        return ProceduresAccess::mayManageTracks($user, ProceduresAccess::currentCompanyId());
    }

    public function view(User $user, Track $track): bool
    {
        return ProceduresAccess::mayManageTracks($user, (int) $track->company_id);
    }

    public function create(User $user): bool
    {
        return ProceduresAccess::mayManageTracks($user, ProceduresAccess::currentCompanyId());
    }

    public function update(User $user, Track $track): bool
    {
        return ProceduresAccess::mayManageTracks($user, (int) $track->company_id);
    }

    public function delete(User $user, Track $track): bool
    {
        return ProceduresAccess::mayManageTracks($user, (int) $track->company_id);
    }
}
