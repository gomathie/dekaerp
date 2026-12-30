<?php

namespace Systems365\Purchase\Support;

use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Support\Policies\Concerns\ChecksCompanyPermission;

/**
 * Who may approve a purchase order over the approval limit.
 *
 * UF-047 (upstream #1909; owner 2026-12-29: "its own permission"): approval
 * used to follow the user's record visibility (Global or Group). Visibility
 * is `global` by default since 2026-09-28, so every buyer approved their own
 * orders and the limit did nothing. Now only the generated Shield permission
 * `approve_purchase_purchase::order` counts, in the order's own company,
 * through the shared ChecksCompanyPermission rule: installation staff holding
 * it (a Multi-Company Admin only in assigned companies), or a member of that
 * company whose role grants it there (membership first: a global role is
 * true for every company id). The Purchase Manager template and the Company
 * Admin baseline hold it. Do not go back to the visibility setting.
 */
class OrderApprovalAccess
{
    use ChecksCompanyPermission;

    public const PERMISSION = 'approve_purchase_purchase::order';

    public function __construct(protected MultiCompanyAdminService $administration) {}

    public function allows(mixed $user, ?int $companyId): bool
    {
        // No company means no decision can be scoped: refuse (fail closed).
        if (! $user instanceof User || ! $companyId) {
            return false;
        }

        return $this->mayManage($user, self::PERMISSION, $companyId);
    }
}
