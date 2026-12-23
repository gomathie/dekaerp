<?php

namespace Systems365\Support\Policies\Concerns;

use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;

/**
 * "Company Admin and up" for a company's own settings records, one rule for
 * every policy that uses it (Sequences UF-029, Letters 2026-12-23):
 *  - installation staff (Super Admin, or a Multi-Company Admin within the
 *    companies assigned to them) holding the permission;
 *  - a member of that company whose role grants the permission there.
 *
 * Membership is the tenant boundary: hasPermissionInCompany() counts a global
 * role in every company, so without it one client's administrator could act
 * in another client's company. A null company means installation staff only.
 *
 * @property MultiCompanyAdminService $administration
 */
trait ChecksCompanyPermission
{
    protected function mayManage(User $user, string $permission, ?int $companyId): bool
    {
        // A permission that does not exist for the guard in use means "no",
        // never an exception: since the Settings list (2026-11-30) every
        // settings page asks this for its navigation, and a missing row made
        // the whole page fail instead of hiding one link.
        try {
            return $this->checkManage($user, $permission, $companyId);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    protected function checkManage(User $user, string $permission, ?int $companyId): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($this->isInstallationStaff($user)) {
            if (! $user->can($permission)) {
                return false;
            }

            return $companyId === null || $this->administration->mayAdministerCompany($user, $companyId);
        }

        if ($companyId === null) {
            return false;
        }

        // Membership first: hasPermissionInCompany() counts a global role in
        // every company, so without it one client's administrator could
        // renumber another client's documents.
        return $this->administration->isCompanyAssigned($user, $companyId)
            && $user->hasPermissionInCompany($permission, $companyId);
    }

    /**
     * Super Admin or Multi-Company Admin: the same people
     * CompanyContext::canSwitchCompanies() names.
     */
    protected function isInstallationStaff(User $user): bool
    {
        return $user->is_active && ($user->isSuperAdmin() || $user->isMultiCompanyAdmin());
    }
}
