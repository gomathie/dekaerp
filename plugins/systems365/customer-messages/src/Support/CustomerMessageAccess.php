<?php

namespace Systems365\CustomerMessage\Support;

use Illuminate\Support\Facades\Schema;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Services\CompanyContext;

/**
 * Who may use customer messages, and where. The one rule: the policy, the
 * pages, the contact page and MessageSender all call it. The sender calls it
 * again because a super-admin Gate::before skips policies.
 *
 * Installing the plugin is global; each company must also switch it on
 * (user, 2026-12-05: "an option to turn on for company").
 */
class CustomerMessageAccess
{
    public const PERMISSION_PREFIX = '_customer_message_message';

    public const SETTINGS_PERMISSION = 'page_customer_message_manage_settings';

    /**
     * @var array<int, bool>|null
     */
    protected ?array $enabled = null;

    public static function enabledFor(?int $companyId): bool
    {
        if (! $companyId || ! PluginEntitlement::enabledForCompany('customer-messages', $companyId)) {
            return false;
        }

        return app(static::class)->flags()[$companyId] ?? false;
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
     * Switching messaging on or off, and its settings: the settings page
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

    public static function flush(): void
    {
        app(static::class)->enabled = null;
    }

    /**
     * @return array<int, bool>
     */
    protected function flags(): array
    {
        if ($this->enabled !== null) {
            return $this->enabled;
        }

        if (! Schema::hasTable('customer_messages_company_settings')) {
            return $this->enabled = [];
        }

        return $this->enabled = CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->pluck('is_enabled', 'company_id')
            ->map(fn ($value): bool => (bool) $value)
            ->all();
    }
}
