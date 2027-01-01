<?php

namespace Systems365\Security;

use DateTimeImmutable;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Systems365\Chatter\Models\Message;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Security\Facades\Bouncer as BouncerFacade;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\User;
use Systems365\Security\Models\UserDevice;
use Systems365\Security\Services\CompanyAdministratorAccount;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Security\Services\PushNotifications;
use Systems365\Security\Services\TenantImpersonation;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\AppCapabilities;

class SecurityServiceProvider extends PackageServiceProvider
{
    public static string $name = 'security';

    public static string $viewNamespace = 'security';

    protected static ?object $impersonationHooksApp = null;

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->isCore()
            ->hasViews()
            ->hasTranslations()
            ->hasRoute('web')
            ->hasRoute('api')
            ->runsMigrations()
            ->hasMigrations([
                '2024_11_11_112529_create_user_invitations_table',
                '2024_11_12_125715_create_teams_table',
                '2024_11_12_130019_create_user_team_table',
                '2024_12_10_101127_add_default_company_id_column_to_users_table',
                '2024_12_13_130906_add_partner_id_to_users_table',
                '2025_08_01_071239_alter_teams_table',
                '2025_08_01_073954_alter_users_table',
                '2025_08_21_082229_alter_roles_table',
                '2025_08_21_101646_alter_users_table',
                '2026_01_23_074142_add_multi_factor_auth_columns_in_users_table',
                '2026_09_18_000001_add_administration_context_to_user_invitations_table',
                '2026_09_18_000002_provision_multi_company_admin_role',
                '2026_09_20_150533_repair_multi_company_admin_install_state',
                // Was missing until 2026-10-21: the role existed in
                // DatabaseSeeder only, so a plugin install never created it.
                '2026_09_24_000001_provision_company_admin_role',
                '2026_10_21_000002_add_must_change_password_to_users_table',
                // SAAS-01: tenant roles become a property of a company
                // membership. Order matters - the pivot must exist before the
                // backfill moves rows into it.
                '2026_10_28_000001_add_unique_membership_to_user_allowed_companies',
                '2026_10_28_000002_create_company_membership_roles_table',
                '2026_10_28_000003_scope_tenant_roles_to_company_memberships',
                // SAAS-06: invitations get a lifecycle (pending/accepted/
                // revoked/expired) so a seat count has something to count.
                '2026_10_28_000005_add_lifecycle_to_user_invitations_table',
                // SAAS-15: the explicit grant for tenant impersonation.
                '2026_11_10_000001_create_tenant_impersonate_permission',
                // The Super Admin's company-scope bypass, never created outside tests.
                '2026_11_10_000002_grant_bypass_company_scope_to_super_admins',
                // Readable company administrator passwords (user, 2026-11-10).
                '2026_11_10_000003_create_security_user_password_vault_table',
                // Existing companies' own administrators become Company Admin (user, 2026-11-11).
                '2026_11_11_000001_make_existing_business_admins_company_admins',
                // "Admin2" becomes "Business Administrator" (user, 2026-11-14).
                '2026_11_14_000001_rename_admin2_business_role',
                // "See dashboard" and "See money figures" per user (user, 2026-11-20).
                '2026_11_20_000001_add_dashboard_switches_to_users_table',
                // Sign in with email or username (user, 2026-11-19).
                '2026_11_20_000002_add_username_to_users_table',
                // Existing Sales Manager roles record payments (user, 2026-11-26).
                '2026_11_26_000001_grant_sales_manager_payment_permission',
                // A deleted company's pending invitations stop working (2026-12-11).
                '2026_12_11_000001_revoke_invitations_of_deleted_companies',
                // The invitation's own language (U145).
                '2026_12_14_000001_add_language_to_user_invitations_table',
                // Existing Sales Manager roles edit price lists (plan 09 PL-Q4, 2026-12-14).
                '2026_12_14_000001_grant_sales_manager_price_list_permissions',
                // Phones of the mobile app (2026-12-19).
                '2026_12_19_000001_create_security_user_devices_table',
                // Existing Purchase Manager roles approve purchase orders (UF-047, 2026-12-30).
                '2026_12_30_000001_grant_purchase_manager_approve_permission',
            ])
            ->hasSettings([
                '2024_11_05_042358_create_user_settings',
                '2025_07_29_064223_create_currency_settings',
                '2026_11_11_000001_add_company_admin_business_role_to_user_settings',
            ])
            ->runsSettings();
    }

    public function packageBooted(): void
    {
        require_once __DIR__.'/Helpers/helpers.php';

        // The mobile app's `procedures` flag (`GET /me`). The Procedures
        // plugin is not merged yet (docs/completed/procedures-plan.md); until
        // its access class exists the flag is false. Its rule is the plan's
        // own: the company's grant, then membership and read permission.
        // Named by string so security never needs the plugin to load.
        AppCapabilities::flag('procedures', function (User $user, int $companyId): bool {
            $access = 'Systems365\\Procedure\\Support\\ProceduresAccess';

            return class_exists($access)
                && $access::enabledFor($companyId)
                && $access::mayRead($user, $companyId);
        });

        // `push` (2026-12-31): true only when the server can send (FCM is
        // configured) and this person has a phone registered for this
        // company. The app then stops asking for a push permission it can
        // never use. Registration already required membership.
        AppCapabilities::flag('push', fn (User $user, int $companyId): bool => app(PushNotifications::class)->enabled()
            && UserDevice::query()->where('user_id', $user->getKey())->where('company_id', $companyId)->exists());

        // A deleted company's pending invitations stop working at once
        // (2026-12-11: a deleted test company's link still opened). On the
        // support Company name, which security's Company also fires. Running
        // twice after a re-boot is harmless: a revoked invitation is skipped.
        Company::deleted(fn (): int => Invitation::revokeForDeletedCompanies());

        // Activity rows written during a support sign-in carry the DEKA
        // administrator (owner, 2026-12-14): the causer is the company's own
        // employee, and the log otherwise credited them with support's work.
        // Re-registering after a re-boot only replaces the same closure.
        if (class_exists(Message::class)) {
            Message::resolveActingUserUsing(function (): ?int {
                $state = app(TenantImpersonation::class)->state();

                return $state === null ? null : (int) $state['impersonator_id'];
            });
        }

        // A Multi-Company Admin (DEKA staff administering tenants) is granted every
        // ability except the ones MultiCompanyAdminService denies, so a staff admin
        // is created by assigning one role and picking companies, with no permission
        // ticking. Two limits keep that from becoming a super admin:
        //
        //  - Only bare permission checks are granted here. A check that carries a
        //    model or class ($arguments) falls through to its policy, so the
        //    per-company containment in UserPolicy, CompanyPolicy and the
        //    Logistics policies still decides those.
        //  - Row visibility is unchanged: bypass_company_scope is denied, so the
        //    company scope still limits every query to their assigned tenants.
        Gate::before(function ($user, string $ability, array $arguments = []) {
            // is_active is checked here too: this callback runs before
            // User::hasPermissionTo(), which is where a deactivated user is
            // normally stopped, so granting without it would re-admit them.
            if (! $user instanceof User || ! $user->is_active || ! $user->isMultiCompanyAdmin()) {
                return null;
            }

            if (app(MultiCompanyAdminService::class)->deniesAbility($ability)) {
                return false;
            }

            return $arguments === [] ? true : null;
        });

        Gate::before(function ($user, string $ability) {
            if ($ability !== 'bypass_ownership_scope') {
                return null;
            }

            if ($user && method_exists($user, 'hasRole') && $user->hasRole(array_filter([
                config('filament-shield.super_admin.name'),
                'super_admin',
            ]))) {
                return true;
            }

            return null;
        });

        // The "Administrator" section on the company form. Contributed through
        // CompanySchemaRegistry because `support` is the base plugin and must
        // not reference `security`; the register() call is idempotent because
        // packageBooted() can run more than once.
        CompanyAdminContributions::register();

        $this->registerImpersonationHooks();
    }

    /**
     * Tenant impersonation (SAAS-15, 2026-11-10). The banner names both
     * people on every admin page. A logout while impersonating is recorded as
     * the end of the session, or the audit would show a start with no end.
     * Every model write made while impersonating is logged with the
     * administrator's id: the user chose to block nothing extra, so this is
     * what keeps those writes traceable to the person who made them.
     */
    protected function registerImpersonationHooks(): void
    {
        // packageBooted() can run more than once on one application, which
        // would show the banner twice and log every write twice. Keyed on the
        // application, not a process-wide flag, because Pest builds a new
        // application per test (same shape as PlatformBillingServiceProvider).
        if (static::$impersonationHooksApp === $this->app) {
            return;
        }

        static::$impersonationHooksApp = $this->app;

        FilamentView::registerRenderHook(PanelsRenderHook::BODY_START, function (): string {
            $impersonation = app(TenantImpersonation::class);
            $state = $impersonation->state();

            if ($state === null || filament()->getCurrentPanel()?->getId() !== 'admin') {
                return '';
            }

            return view('security::impersonation-banner', [
                'target'       => Auth::guard('web')->user(),
                'impersonator' => $impersonation->impersonator(),
                'company'      => Company::withoutGlobalScopes()->find($state['company_id']),
                'expiresAt'    => new DateTimeImmutable($state['expires_at']),
            ])->render();
        });

        Event::listen(Logout::class, function (): void {
            app(TenantImpersonation::class)->end('logout');
        });

        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen('eloquent.'.$event.': *', function (string $name, array $payload) use ($event): void {
                $model = $payload[0] ?? null;

                if (! $model instanceof Model || app()->runningInConsole() && ! app()->runningUnitTests()) {
                    return;
                }

                $state = app(TenantImpersonation::class)->state();

                if ($state === null) {
                    return;
                }

                Log::notice('Write during impersonation.', [
                    'event'           => $event,
                    'model'           => $model::class,
                    'key'             => $model->getKey(),
                    'impersonator_id' => $state['impersonator_id'],
                    'impersonated_id' => $state['target_id'],
                    'company_id'      => $state['company_id'],
                ]);
            });
        }
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(SecurityPlugin::make());
        });

        // Scoped: the resolver memoises whether the membership store exists, and
        // that answer must live for one request, not for the process.
        $this->app->scoped(TenantRoleResolver::class);

        // Scoped for the same reason: it remembers each company's administrators
        // for the request (Sentry DEKAERP-2T), cleared below on any write.
        $this->app->scoped(CompanyAdministratorAccount::class);

        // The resolver also remembers memberships and tenant-role answers for
        // the request (Sentry DEKAERP-1Q to 1W). Any write to the tables those
        // answers come from clears them, whichever code path made it: Filament
        // forms, services, Shield's role editor. Listing writers by hand would
        // miss the next new one, and a stale answer is a permission bug.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query): void {
            if (! $this->app->resolved(TenantRoleResolver::class)
                || ! preg_match('/^\s*(insert|update|delete)\b/i', $query->sql)
                || ! preg_match('/\b"?(user_allowed_companies|company_membership_roles|role_has_permissions|model_has_roles|model_has_permissions|roles|permissions)"?\b/i', $query->sql)) {
                return;
            }

            $this->app->make(TenantRoleResolver::class)->forget();
        });

        // The administrator list also reads users (a legacy admin is found by
        // default_company_id), so a write to users clears it too.
        Event::listen(QueryExecuted::class, function (QueryExecuted $query): void {
            if (! $this->app->resolved(CompanyAdministratorAccount::class)
                || ! preg_match('/^\s*(insert|update|delete)\b/i', $query->sql)
                || ! preg_match('/\b"?(users|user_allowed_companies|company_membership_roles|model_has_roles|roles)"?\b/i', $query->sql)) {
                return;
            }

            $this->app->make(CompanyAdministratorAccount::class)->forgetAdministrators();
        });

        // A rolled-back write leaves nothing in the tables, but an answer read
        // between the write and the rollback would still remember it (refused
        // company onboarding attaches, then rolls back). Forget on rollback too.
        Event::listen(TransactionRolledBack::class, function (): void {
            if ($this->app->resolved(TenantRoleResolver::class)) {
                $this->app->make(TenantRoleResolver::class)->forget();
            }

            if ($this->app->resolved(CompanyAdministratorAccount::class)) {
                $this->app->make(CompanyAdministratorAccount::class)->forgetAdministrators();
            }
        });

        $loader = AliasLoader::getInstance();

        $loader->alias('bouncer', BouncerFacade::class);

        $this->app->singleton('bouncer', Bouncer::class);
        $this->app->singleton(PermissionRegistrar::class);
    }
}
