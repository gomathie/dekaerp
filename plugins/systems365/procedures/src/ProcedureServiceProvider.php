<?php

namespace Systems365\Procedure;

use Filament\Panel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Procedure\Filament\OverviewCard;
use Systems365\Procedure\Filament\ProductContributions;
use Systems365\Procedure\Listeners\ProvisionDefaultSpacesOnGrant;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Policies\ProcedurePolicy;
use Systems365\Procedure\Policies\SpacePolicy;
use Systems365\Procedure\Policies\TrackPolicy;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Services\AppCapabilities;

/**
 * Procedures (plan 12, D-SOP-1): a per-company library of written
 * procedures. Granted per company through company_plugin like every module,
 * with no switch of its own; ProceduresAccess is the one rule for who may
 * read, edit, publish and manage tracks.
 */
class ProcedureServiceProvider extends PackageServiceProvider
{
    public static string $name = 'procedures';

    public static string $viewNamespace = 'procedures';

    /**
     * The read permissions every existing role receives on the first install
     * (D-SOP-14: readers are everyone, writers are few).
     */
    public const READ_PERMISSIONS = [
        'view_any_procedure_procedure',
        'view_procedure_procedure',
    ];

    protected static bool $firstInstall = false;

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            // A literal list: support's MigrationRegistrationTest reads it as
            // text, and a constant would make it skip this plugin.
            ->hasMigrations([
                '2026_12_18_000001_create_procedures_spaces_and_folders_table',
                '2026_12_18_000002_create_procedures_table',
                '2026_12_18_000003_create_procedures_photos_and_attachments_table',
                '2026_12_18_000004_create_procedures_versions_table',
                '2026_12_18_000005_make_procedures_versions_immutable',
                '2026_12_18_000006_create_procedures_field_notes_table',
                '2026_12_18_000007_add_checked_by_to_procedures_table',
                '2026_12_18_000008_create_procedures_tracks_table',
                '2026_12_24_000001_create_procedures_company_settings_table',
                '2026_12_24_000002_provision_default_procedure_spaces',
            ])
            ->hasRoutes(['web', 'api'])
            ->runsMigrations()
            ->hasDependencies([
                'products',
            ])
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->startWith(function (): void {
                        static::rememberWhetherFirstInstall();
                    })
                    ->installDependencies()
                    ->runsMigrations()
                    ->endWith(function (): void {
                        // Before the read grant, which clears the first-install
                        // flag. The plugin was granted to every company just
                        // before endWith, without the grants-changed event.
                        static::provisionDefaultSpacesOnFirstInstall();
                        static::grantReadOnFirstInstall();
                    });
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                //
            })
            ->icon('procedures');
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ProcedurePlugin::make());
        });
    }

    public function packageBooted(): void
    {
        Gate::policy(Procedure::class, ProcedurePolicy::class);
        Gate::policy(Space::class, SpacePolicy::class);
        Gate::policy(Folder::class, SpacePolicy::class);
        Gate::policy(Track::class, TrackPolicy::class);

        // A company given Procedures gets its default spaces (2026-12-24);
        // grantDefaults() announces this for a new company too. Marked on the
        // application, not a static flag: boot repeats within one
        // application, and a rebuilt test application needs the listener
        // again. Never gated in register() (cached routes).
        if (Package::isPluginInstalled(static::$name) && ! $this->app->bound('procedures.grants-listener')) {
            $this->app->instance('procedures.grants-listener', true);

            Event::listen(PluginEntitlementService::GRANTS_CHANGED_EVENT, [ProvisionDefaultSpacesOnGrant::class, 'handle']);
        }

        // The mobile app shows Procedures to whoever may read them in that
        // company: the read page's own rule. Keyed: a second boot replaces it.
        AppCapabilities::flag('procedures', fn (User $user, int $companyId): bool => ProceduresAccess::mayRead($user, $companyId));

        // Plan 12 Task 10: "How to set this up" on a product's page.
        ProductContributions::register();

        // Plan 12 Task 7: checks overdue, due soon and field notes to review
        // on the Overview, for editors of the current company only
        // (OverviewCard::visible()). Keyed, so a second boot replaces rather
        // than duplicates.
        DashboardCardRegistry::card(
            'procedures',
            fn (): bool  => OverviewCard::visible(),
            fn (): array => OverviewCard::data(),
            sort: 85,
        );

        // Needs attention under the Operations tab, only when Invoices (which
        // owns the Overview) is installed; Procedures does not depend on it.
        // Editors see the company's items, an owner only their own overdue
        // procedures (OverviewCard::attention()).
        if (class_exists(OverviewRegistry::class)) {
            OverviewRegistry::register(
                'procedures',
                fn (): string => __('procedures::checks-and-notes.overview.label'),
                [],
                fn (): array => [],
                fn (): bool  => OverviewCard::attentionVisible(),
                sort: 85,
                attention: fn (): array => OverviewCard::attention(),
            );
        }
    }

    /**
     * Read before the install command marks the plugin installed. This
     * command also runs for an installed plugin (directly, and as a
     * dependency of a later plugin), and granting on every run would undo a
     * removal made on the Roles screen.
     */
    public static function rememberWhetherFirstInstall(): void
    {
        static::$firstInstall = ! Package::isPluginInstalled(static::$name);
    }

    /**
     * The first install grants Procedures to every company without
     * announcing it, so the default spaces are given here. A later install
     * run does nothing: each company is given its spaces once
     * (DefaultSpaces), and a read-only one is skipped and logged.
     */
    public static function provisionDefaultSpacesOnFirstInstall(): void
    {
        if (! static::$firstInstall) {
            return;
        }

        // The grants were written moments ago in this process.
        PluginAccess::flush();

        $listener = new ProvisionDefaultSpacesOnGrant;

        DB::table('companies')->whereNull('deleted_at')->orderBy('id')->pluck('id')
            ->each(fn ($id) => $listener->handle((int) $id));
    }

    public static function grantReadOnFirstInstall(): int
    {
        if (! static::$firstInstall) {
            return 0;
        }

        static::$firstInstall = false;

        return static::grantReadToExistingRoles();
    }

    /**
     * Read access for the roles that exist when Procedures is first installed
     * (D-SOP-14). New templates get it from RoleTemplateProvisioner::TEMPLATES.
     *
     * Why here and not in a deploy migration: until the plugin is installed
     * the Roles screen shows no Procedures boxes, so saving any role in that
     * window (EditRole::afterSave() -> syncPermissionsByNames()) deleted a
     * grant written at deploy. Granting on the first install, as Deka AI
     * does, leaves no such window; a re-install grants nothing, so a removal
     * on the Roles screen survives. Adding only.
     *
     * System roles are installation staff (Admin gets every permission from
     * erp:sync-permissions; the others bypass by role). The Company Admin
     * role holds no business permission by design (CompanyAdminRoleProvisioner);
     * administrators reach procedures through their business role and
     * ProceduresAccess.
     *
     * The permission rows are created by name because the install command
     * generates Shield permissions only after endWith; Shield finds them and
     * adds none. Roles and permissions are installation rows written by query,
     * so no company's data is touched and the read-only guard is not involved.
     */
    public static function grantReadToExistingRoles(): int
    {
        $roleIds = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereNotIn(DB::raw('LOWER(name)'), Role::getSystemRoleNames())
            ->whereRaw('LOWER(name) <> ?', [mb_strtolower(Role::COMPANY_ADMIN)])
            ->pluck('id');

        if ($roleIds->isEmpty()) {
            return 0;
        }

        DB::table('permissions')->insertOrIgnore(array_map(fn (string $name): array => [
            'name'       => $name,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ], self::READ_PERMISSIONS));

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', self::READ_PERMISSIONS)
            ->pluck('id');

        $added = DB::table('role_has_permissions')->insertOrIgnore(
            $roleIds->crossJoin($permissionIds)
                ->map(fn (array $pair): array => ['role_id' => (int) $pair[0], 'permission_id' => (int) $pair[1]])
                ->all()
        );

        // Two registrars keep separate caches (AGENTS.md): flush both.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $added;
    }
}
