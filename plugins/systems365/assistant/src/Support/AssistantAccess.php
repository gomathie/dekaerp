<?php

namespace Systems365\Assistant\Support;

use Illuminate\Support\Facades\Schema;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Models\PlatformSetting;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyContext;

/**
 * Who may use Ask DEKA, and where. The one rule: the top-bar button, the
 * settings page and AssistantService all call it. The service calls it again
 * because a super-admin Gate::before skips policies.
 *
 * Three switches, all required (plan §4): the company's grant
 * (company_plugin), the company's own switch, and the platform kill switch.
 * Then the person: membership of the company first (a global Company Admin
 * role is true for every company id), then the page permission handed out by
 * the role templates (AQ3), or an administrator of that company.
 */
class AssistantAccess
{
    public const PLUGIN = 'assistant';

    public const USE_PERMISSION = 'page_assistant_ask_deka';

    public const SETTINGS_PERMISSION = 'page_assistant_manage_settings';

    public static function currentCompanyId(): ?int
    {
        $id = app(CompanyContext::class)->currentId();

        return $id ? (int) $id : null;
    }

    /**
     * Granted and switched on for this company. The platform pause is checked
     * separately so the panel can say why it is unavailable.
     */
    public static function enabledFor(?int $companyId): bool
    {
        if (! $companyId || ! PluginEntitlement::enabledForCompany(static::PLUGIN, $companyId)) {
            return false;
        }

        if (! Schema::hasTable('assistant_company_settings')) {
            return false;
        }

        return CompanySetting::forCompany($companyId)->is_enabled;
    }

    /**
     * May this person ask questions in this company right now (pause aside)?
     */
    public static function mayUse(?User $user, ?int $companyId): bool
    {
        if (! $user instanceof User || ! $companyId || ! ($user->is_active ?? false)) {
            return false;
        }

        if (! static::enabledFor($companyId)) {
            return false;
        }

        return static::administers($user, $companyId)
            || (static::isMember($user, $companyId) && $user->can(static::USE_PERMISSION));
    }

    /**
     * May this person switch Ask DEKA on or off for the company, or agree to
     * sending the company's figures? Needs the grant, not the switch: the
     * settings page is where it is switched on.
     */
    public static function mayManage(?User $user, ?int $companyId): bool
    {
        if (! $user instanceof User || ! $companyId || ! ($user->is_active ?? false)) {
            return false;
        }

        if (! PluginEntitlement::enabledForCompany(static::PLUGIN, $companyId)) {
            return false;
        }

        return static::administers($user, $companyId)
            || (static::isMember($user, $companyId) && $user->can(static::SETTINGS_PERMISSION));
    }

    /**
     * Has the company agreed to send its own figures to the provider (AQ4)?
     */
    public static function dataToolsAllowed(int $companyId): bool
    {
        return static::enabledFor($companyId) && CompanySetting::forCompany($companyId)->data_tools_enabled;
    }

    /**
     * Has the company agreed to send the text of its published procedures to
     * the provider? Its own agreement: dataToolsAllowed() covers figures only
     * ("counts and totals, never names or notes").
     */
    public static function procedureTextAllowed(int $companyId): bool
    {
        return static::enabledFor($companyId) && CompanySetting::forCompany($companyId)->procedures_text_enabled;
    }

    /**
     * Who may give that agreement: a Company Admin who is a member of the
     * company. Not a role holding the settings permission, and not DEKA staff
     * on the client's behalf: it is the client's own know-how that leaves.
     * Anyone who manages the settings may withdraw it.
     */
    public static function mayAgreeToProcedureText(?User $user, ?int $companyId): bool
    {
        return static::mayManage($user, $companyId)
            && static::isMember($user, $companyId)
            && $user->isCompanyAdmin($companyId);
    }

    public static function isPaused(): bool
    {
        return PlatformSetting::isPaused();
    }

    /**
     * Only an active Super Admin runs the platform switch and sees use across
     * companies.
     */
    public static function isPlatformAdmin(?User $user): bool
    {
        return $user instanceof User
            && ($user->is_active ?? false)
            && $user->isSuperAdmin();
    }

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
