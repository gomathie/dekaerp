<?php

namespace Systems365\Procedure\Support;

use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyContext;

/**
 * Who may use Procedures, and where (plan 14, D-SOP-1, D-SOP-14). The one
 * rule: the cluster, the resources, the policies and every service call it.
 * Services call it again because the super-admin Gate::before skips
 * policies, and a Livewire call can be sent without the page.
 *
 * The module is the company's grant only (company_plugin); there is no
 * company switch of its own (D-SOP-1). Then the person: active, and a member
 * of that company before any permission is read, because a global role is
 * true for every company id. A Company Admin of that company (or installation
 * staff administering it) may do everything ("Company Admin gets all").
 */
class ProceduresAccess
{
    public const PLUGIN = 'procedures';

    public const READ_PERMISSION = 'view_any_procedure_procedure';

    public const CREATE_PERMISSION = 'create_procedure_procedure';

    public const EDIT_PERMISSION = 'update_procedure_procedure';

    public const DELETE_PERMISSION = 'delete_procedure_procedure';

    public const PUBLISH_PERMISSION = 'publish_procedure_procedure';

    public const MANAGE_TRACKS_PERMISSION = 'manage_procedure_track';

    /**
     * The company's grant. No company means no procedures: there is nothing
     * to file a procedure under, so this fails closed.
     */
    public static function enabledFor(?int $companyId): bool
    {
        return (bool) $companyId && PluginEntitlement::enabledForCompany(static::PLUGIN, $companyId);
    }

    /**
     * True when one of the companies active in this session has the grant.
     */
    public static function enabledForCurrent(): bool
    {
        $context = app(CompanyContext::class);

        $ids = $context->activeIds();

        if ($ids === [] && $context->currentId()) {
            $ids = [$context->currentId()];
        }

        foreach ($ids as $id) {
            if (static::enabledFor((int) $id)) {
                return true;
            }
        }

        return false;
    }

    public static function ensureEnabled(?int $companyId): void
    {
        if (! static::enabledFor($companyId)) {
            throw ProceduresNotEnabledException::forCompany($companyId);
        }
    }

    public static function currentCompanyId(): ?int
    {
        $id = app(CompanyContext::class)->currentId();

        return $id ? (int) $id : null;
    }

    public static function mayRead(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::READ_PERMISSION);
    }

    /**
     * A new procedure needs create, not update: Shield generates both, and a
     * role given only update must not start procedures (review 2026-12-17).
     */
    public static function mayCreate(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::CREATE_PERMISSION);
    }

    public static function mayEdit(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::EDIT_PERMISSION);
    }

    public static function mayDelete(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::DELETE_PERMISSION);
    }

    public static function mayPublish(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::PUBLISH_PERMISSION);
    }

    public static function mayManageTracks(?User $user, ?int $companyId): bool
    {
        return static::allows($user, $companyId, static::MANAGE_TRACKS_PERMISSION);
    }

    /**
     * Whether the person works in that company at all: installation staff
     * administering it, or a member. Used to tell a foreign id (a folder of
     * another company) from one the person may be refused for lack of a
     * permission. Answers nothing about permissions or the grant.
     */
    public static function worksIn(?User $user, ?int $companyId): bool
    {
        if (! $user instanceof User || ! $companyId) {
            return false;
        }

        return static::administers($user, $companyId) || static::isMember($user, $companyId);
    }

    /**
     * Inactive users, a missing company and a company without the grant are
     * refused before anything else. HiTrace and TRACE365 work in the same
     * trade, so one company must never read another's procedures.
     */
    protected static function allows(?User $user, ?int $companyId, string $permission): bool
    {
        if (! $user instanceof User || ! $companyId || ! ($user->is_active ?? false)) {
            return false;
        }

        if (! static::enabledFor($companyId)) {
            return false;
        }

        if (static::administers($user, $companyId)) {
            return true;
        }

        // Membership first: a tenant role held in another company, or a
        // global role, answers true for every company id.
        if (! static::isMember($user, $companyId)) {
            return false;
        }

        try {
            return $user->hasPermissionInCompany($permission, $companyId);
        } catch (PermissionDoesNotExist) {
            // Not generated yet (permission sync pending): refused, not an error.
            return false;
        }
    }

    /**
     * A Super Admin, a Multi-Company Admin assigned to the company, or a
     * Company Admin who is a member of it. The Company Admin role alone is
     * true for every company id, so it counts only with membership.
     */
    protected static function administers(User $user, int $companyId): bool
    {
        if (app(MultiCompanyAdminService::class)->mayAdministerCompany($user, $companyId)) {
            return true;
        }

        return static::isMember($user, $companyId) && $user->isCompanyAdmin($companyId);
    }

    protected static function isMember(User $user, int $companyId): bool
    {
        return in_array($companyId, app(TenantRoleResolver::class)->membershipIds($user), true);
    }
}
