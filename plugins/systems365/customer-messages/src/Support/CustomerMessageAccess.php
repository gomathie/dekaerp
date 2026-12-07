<?php

namespace Systems365\CustomerMessage\Support;

use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyContext;

/**
 * Who may use customer messages, and where. The one rule: the policy, the
 * pages, the contact page, the Contacts list and MessageSender all call it.
 * The sender calls it again because a super-admin Gate::before skips policies.
 *
 * Messages are part of Contacts for every company (user, 2026-12-07: "merge
 * into Contacts, available to every company"). There is no module to grant
 * and no per-company switch any more; what is left is the tenant boundary
 * (membership of the company) and the Shield permission.
 *
 * Superseded 2026-12-07: "Installing the plugin is global; each company must
 * also switch it on" (user, 2026-12-05). The `is_enabled` column of
 * `customer_messages_company_settings` is no longer read.
 */
class CustomerMessageAccess
{
    public const PERMISSION_PREFIX = '_customer_message_message';

    public const SETTINGS_PERMISSION = 'page_customer_message_manage_settings';

    /**
     * Every permission Shield generates for messages. One list, read by the
     * migration that gives them to the existing Sales Manager role.
     *
     * @var list<string>
     */
    public const PERMISSIONS = [
        'view_any_customer_message_message',
        'view_customer_message_message',
        'create_customer_message_message',
        'update_customer_message_message',
        'delete_customer_message_message',
        'send_customer_message_message',
        self::SETTINGS_PERMISSION,
    ];

    /**
     * Every company has messages. Only a missing company is refused: with no
     * company there is no customer list to send to, so this fails closed.
     */
    public static function enabledFor(?int $companyId): bool
    {
        return (bool) $companyId;
    }

    public static function currentCompanyId(): ?int
    {
        $id = app(CompanyContext::class)->currentId();

        return $id ? (int) $id : null;
    }

    /**
     * May this user do `$ability` (view_any, view, create, update, delete,
     * send) with messages of this company?
     *
     * Membership comes first: a global Company Admin role is true for every
     * company id, so it is never enough on its own.
     */
    public static function allows(?User $user, ?int $companyId, string $ability): bool
    {
        if (! $user instanceof User || ! $companyId || ! ($user->is_active ?? false)) {
            return false;
        }

        if (! static::enabledFor($companyId)) {
            return false;
        }

        return static::administers($user, $companyId)
            || (static::isMember($user, $companyId) && $user->can($ability.static::PERMISSION_PREFIX));
    }

    /**
     * The message settings (the line added to every SMS): the settings page
     * permission, or an administrator of that company.
     */
    public static function mayManageSettings(?User $user, ?int $companyId): bool
    {
        if (! $user instanceof User || ! $companyId || ! ($user->is_active ?? false)) {
            return false;
        }

        return static::administers($user, $companyId)
            || (static::isMember($user, $companyId) && $user->can(static::SETTINGS_PERMISSION));
    }

    /**
     * A Super Admin, a Multi-Company Admin assigned to the company, or a
     * Company Admin who is a member of it.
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
