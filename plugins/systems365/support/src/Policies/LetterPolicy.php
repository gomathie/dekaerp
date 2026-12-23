<?php

namespace Systems365\Support\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\Concerns\ChecksCompanyPermission;

/**
 * Letters (HiTrace, user 2026-12-22: "privy to company admins as they are
 * administrative documents", plus a permission any role can be given).
 *
 * The same rule as numbering (ChecksCompanyPermission): installation staff
 * holding the permission, or a member of the letter's company whose role
 * grants it there. Company Admin gets the permissions from its baseline
 * (CompanyAdminRoleProvisioner). Everyone else is refused.
 *
 * LetterWriter asks these same methods again before every write, because
 * the super-admin Gate::before skips policies and a Livewire call can be
 * forged.
 */
class LetterPolicy
{
    use ChecksCompanyPermission;
    use HandlesAuthorization;

    public function __construct(protected MultiCompanyAdminService $administration) {}

    public function viewAny(User $user): bool
    {
        return $this->mayManage($user, 'view_any_support_letter', current_company_id());
    }

    public function view(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, 'view_support_letter', (int) $letter->company_id);
    }

    public function create(User $user): bool
    {
        return $this->createIn($user, current_company_id());
    }

    public function createIn(User $user, ?int $companyId): bool
    {
        return $this->mayManage($user, 'create_support_letter', $companyId);
    }

    public function update(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, 'update_support_letter', (int) $letter->company_id);
    }

    public function delete(User $user, Letter $letter): bool
    {
        return $this->mayManage($user, 'delete_support_letter', (int) $letter->company_id);
    }

    /**
     * Bulk delete stays with installation staff, as for numbering; the bulk
     * action also checks delete() on every row.
     */
    public function deleteAny(User $user): bool
    {
        return $this->isInstallationStaff($user) && $user->can('delete_any_support_letter');
    }
}
