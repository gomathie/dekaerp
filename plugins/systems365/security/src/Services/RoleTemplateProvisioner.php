<?php

namespace Systems365\Security\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;

/**
 * Ready-made business roles (comprehensive review CR-5, 2026-11-13), so a
 * company's users can be given a sensible role instead of hand-ticked
 * permissions.
 *
 * Decision taken while the user was away (option A in the plan): these are
 * installation-wide roles, not per-company copies. Roles have no company
 * column and Spatie keeps (name, guard) unique, so per-company copies need a
 * schema change to a security boundary; that stays possible later (option B).
 *
 * Rules that keep this safe:
 *  - A template is created only when missing, with its permissions at that
 *    moment. Later runs never touch an existing role, so an edit made on the
 *    Roles screen survives every deploy. (Two narrow exceptions:
 *    stripAdminDenied() only removes what a Company Admin may never hold,
 *    and a new EXTRA_PERMISSIONS entry is added once by its own migration.)
 *  - Templates hold business permissions only. Security, roles, plugins,
 *    scope bypasses and impersonation never match a template's plugins, and
 *    are filtered out again by name as a backstop.
 *  - Who may assign one is unchanged: a Company Admin can hand out only a
 *    role whose permissions they hold themselves
 *    (MultiCompanyAdminService::scopeAssignableRoles), and module switches
 *    still decide what a company can open.
 */
class RoleTemplateProvisioner
{
    public const FULL = 'full';

    /** Everything except deleting, restoring and force-deleting. */
    public const STANDARD = 'standard';

    public const VIEW = 'view';

    /**
     * Role name => [permission plugin key => access]. The plugin key is the
     * one Shield builds names from (`<affix>_<plugin>_<model>`, `page_<plugin>_...`).
     *
     * Every template reads procedures (plan 12 D-SOP-14, 2026-12-18: readers
     * are everyone, writers are few). Existing roles get read once, on
     * Procedures' first install (ProcedureServiceProvider::grantReadToExistingRoles(),
     * not a deploy migration: until the plugin is installed the Roles screen
     * has no Procedures boxes and saving a role there deleted the grant);
     * writing stays a deliberate grant.
     *
     * @var array<string, array<string, string>>
     */
    public const TEMPLATES = [
        'Finance Manager' => ['account' => self::FULL, 'accounting' => self::FULL, 'invoice' => self::FULL, 'procedure' => self::VIEW],
        'Accountant'      => ['account' => self::STANDARD, 'accounting' => self::STANDARD, 'invoice' => self::STANDARD, 'procedure' => self::VIEW],
        'HR Manager'      => [
            'employee'   => self::FULL, 'time_off' => self::FULL, 'recruitment' => self::FULL,
            'attendance' => self::FULL, 'timesheet' => self::FULL, 'procedure' => self::VIEW,
        ],
        // Payroll is built on another branch; its permissions join this role
        // the first time it is created after that plugin is installed.
        'Payroll Officer' => [
            'payroll'    => self::STANDARD, 'employee' => self::VIEW, 'time_off' => self::VIEW,
            'attendance' => self::VIEW, 'timesheet' => self::VIEW, 'procedure' => self::VIEW,
        ],
        // Messages to customers are part of Contacts (user, 2026-12-07), so
        // the role that works with customers may write and send them. An
        // existing Sales Manager role got them once, from customer-messages
        // migration 2026_12_07_000001.
        'Sales Manager' => [
            'sale'      => self::FULL, 'contact' => self::STANDARD, 'partner' => self::STANDARD,
            'product'   => self::VIEW, 'invoice' => self::VIEW, 'customer_message' => self::STANDARD,
            'procedure' => self::VIEW,
        ],
        'Inventory Manager' => ['inventory' => self::FULL, 'product' => self::STANDARD, 'purchase' => self::VIEW, 'procedure' => self::VIEW],
        // UF-047 (upstream #1909, owner 2026-12-29): the role that approves
        // purchase orders over the approval limit (its extra below).
        'Purchase Manager' => [
            'purchase'  => self::FULL, 'contact' => self::STANDARD, 'partner' => self::STANDARD,
            'product'   => self::VIEW, 'invoice' => self::VIEW, 'procedure' => self::VIEW,
        ],
        // fleet: vehicles and drivers left Logistics in F0 (2026-12-10).
        'Logistics Manager' => [
            'logistics' => self::FULL, 'fleet' => self::FULL, 'contact' => self::VIEW, 'partner' => self::VIEW,
            'procedure' => self::VIEW,
        ],
        'Standard Employee' => ['project' => self::VIEW, 'timesheet' => self::STANDARD, 'time_off' => self::VIEW, 'procedure' => self::VIEW],
        // Plan 11 WF-1 (2026-12-14): factory roles. Drivers keep no login (D6).
        // *Widened 2026-12-23:* a driver may have a login for the phone app
        // (the "Driver" template below); factory gate drivers still do not.
        // A new installation gets these when the template is first created.
        // Deploy sync creates a missing template; an existing one is never reset.
        'Production operator' => [
            'water_factory' => self::VIEW, 'manufacturing' => self::VIEW,
            'inventory'     => self::VIEW, 'product' => self::VIEW, 'procedure' => self::VIEW,
        ],
        'QC approver' => [
            'water_factory' => self::VIEW, 'inventory' => self::VIEW, 'product' => self::VIEW,
            'procedure'     => self::VIEW,
        ],
        'Storekeeper' => [
            'inventory'     => self::STANDARD, 'logistics' => self::VIEW,
            'water_factory' => self::VIEW, 'product' => self::VIEW, 'procedure' => self::VIEW,
        ],
        'Dispatcher' => [
            'logistics'     => self::STANDARD, 'fleet' => self::VIEW,
            'water_factory' => self::VIEW, 'contact' => self::VIEW, 'procedure' => self::VIEW,
        ],
        'Cashier' => [
            'invoice'   => self::VIEW, 'account' => self::VIEW, 'water_factory' => self::VIEW,
            'procedure' => self::VIEW,
        ],
        // Plan 13 GF-5 (owner, 2026-12-21: "New Loader template"): loads at
        // the gate and nothing else; it sees the factory screens read-only.
        'Loader' => [
            'water_factory' => self::VIEW, 'procedure' => self::VIEW,
        ],
        // Plan 13 GF-7 (§6.5): security records gate money and sees his own,
        // nothing else; so no water factory access level, only the extras.
        'Gate security' => [
            'procedure' => self::VIEW,
        ],
        // Driver phone API (user, 2026-12-23): a driver with a login acts on
        // their own trips from the app only, so no screen access level; the
        // single abilities the services ask are the extras below. Which
        // trips are theirs is DriverAccess, not this role.
        'Driver' => [
            'procedure' => self::VIEW,
        ],
        'Factory manager' => [
            'water_factory' => self::STANDARD, 'manufacturing' => self::STANDARD,
            'inventory'     => self::STANDARD, 'logistics' => self::STANDARD,
            'invoice'       => self::VIEW, 'product' => self::VIEW, 'fleet' => self::VIEW,
            'procedure'     => self::VIEW,
        ],
    ];

    /**
     * Plugins the company administrators' business role holds beyond what
     * the templates cover (coverBusinessRole()).
     *
     * Procedures (plan 12 D-SOP-14, "Company Admin gets all"): templates only
     * read, so without this no Company Admin could edit, publish or manage
     * tracks, nor hand those rights to a role (a Company Admin assigns only
     * what they hold). The Company Admin role itself stays free of business
     * permissions (CompanyAdminRoleProvisioner); ProceduresAccess also admits
     * a member Company Admin directly, so this matters for Filament's own
     * permission checks and for role assignment.
     *
     * @var array<string, string>
     */
    public const BUSINESS_ROLE_PLUGINS = [
        'procedure' => self::FULL,
    ];

    /**
     * Single permissions a template holds beyond its plugin access levels.
     *
     * Sales Manager records payments (user, 2026-11-26): sales staff take
     * money at the counter, and Record payment needs the Invoices module's
     * payment permission, which "invoice => view" does not give.
     *
     * Given when a template is created, and covered by the administrators'
     * business role on every sync. An existing role gets a new extra once,
     * from a migration (addExtraPermissions()), never on every sync: a later
     * removal on the Roles screen must survive deploys like any other edit.
     *
     * @var array<string, list<string>>
     */
    public const EXTRA_PERMISSIONS = [
        // Ask DEKA for every template (AQ3, user 2026-12-10: "all users").
        // Existing roles get it once, when the assistant plugin is first
        // installed (AssistantServiceProvider), never on every sync.
        'Finance Manager'   => ['page_assistant_ask_deka'],
        'Accountant'        => ['page_assistant_ask_deka'],
        'HR Manager'        => ['page_assistant_ask_deka'],
        'Payroll Officer'   => ['page_assistant_ask_deka'],
        // Sales Manager edits price lists (plan 09 PL-Q4). Existing Sales
        // Manager roles get them once, from the 2026-12-14 migration.
        'Sales Manager'     => [
            'create_invoice_payment', 'page_assistant_ask_deka',
            'create_product_price::list', 'update_product_price::list',
        ],
        'Inventory Manager' => ['page_assistant_ask_deka'],
        // UF-047 (#1909): approving an order over the limit is its own
        // permission. An existing Purchase Manager role gets it once, from
        // security migration 2026_12_30_000001.
        'Purchase Manager'  => ['approve_purchase_purchase::order', 'page_assistant_ask_deka'],
        'Logistics Manager' => ['page_assistant_ask_deka'],
        'Standard Employee' => ['page_assistant_ask_deka'],
        // Factory extras are the abilities VIEW does not give. Release and
        // MoMo verify stay off the operator and the dispatcher on purpose.
        'Production operator' => [
            'create_water_factory_shift', 'update_water_factory_shift',
            'submit_water_factory_shift', 'page_assistant_ask_deka',
            // GF-8: the operator closes the day after the floor count.
            'close_water_factory_factory::day',
        ],
        'QC approver' => ['release_inventory_lot', 'page_assistant_ask_deka'],
        'Storekeeper' => ['page_water_factory_loading', 'page_assistant_ask_deka'],
        'Dispatcher'  => [
            'dispatch_logistics_trip', 'page_water_factory_loading', 'page_assistant_ask_deka',
        ],
        'Cashier' => [
            'create_invoice_payment', 'verify_mobile_money_account_payment',
            'close_water_factory_closeout', 'page_assistant_ask_deka',
            // Plan 13 D-GF-1: the office person who takes payments often
            // also hands out and takes back film and bags.
            'issue_materials_water_factory_shift',
            // Plan 13 GF-5: the office sells at the gate.
            'create_water_factory_gate::sale',
            // D-GF-15: whoever meets a new driver first adds him (owner).
            'create_water_factory_gate::driver',
            // GF-7 / D-GF-16: the office counts gate money in and may record
            // it for a guard who phoned it in.
            'view_any_water_factory_gate::collection', 'handover_water_factory_gate::collection',
            'record_for_others_water_factory_gate::collection',
            // GF-10: the office reads the day's closing report.
            'page_water_factory_closing_report',
        ],
        'Loader'          => ['load_water_factory_gate::sale', 'create_water_factory_gate::driver', 'page_assistant_ask_deka'],
        'Gate security'   => ['view_any_water_factory_gate::collection', 'create_water_factory_gate::collection'],
        // Start uses the trip's "dispatch" ability (DispatchService::start),
        // delivery asks mark_delivered and capture_pod, fuel asks Fleet's
        // create. Without them every phone action is refused with 403.
        'Driver' => [
            'dispatch_logistics_trip', 'complete_logistics_trip',
            'mark_delivered_logistics_shipment', 'capture_pod_logistics_shipment',
            'create_fleet_fuel::entry',
        ],
        'Factory manager' => [
            'submit_water_factory_shift', 'reverse_water_factory_shift',
            'close_water_factory_closeout', 'release_inventory_lot',
            // Plan 13 GF-2: the manager adds and removes baggers; STANDARD
            // stops before delete and restore.
            'delete_water_factory_bagger', 'restore_water_factory_bagger',
            'issue_materials_water_factory_shift',
            'load_water_factory_gate::sale', 'delete_water_factory_credit::customer',
            'delete_water_factory_gate::driver', 'restore_water_factory_gate::driver',
            'view_any_water_factory_gate::collection', 'handover_water_factory_gate::collection',
            'record_for_others_water_factory_gate::collection',
            // GF-8: the manager and the operator close the factory day.
            'close_water_factory_factory::day',
            // GF-9: only the manager decides differences (D-GF-12).
            'decide_water_factory_difference',
            // GF-10: the closing report and bagger pay.
            'page_water_factory_closing_report',
            // GF-13: "What does your company make?". Here so the
            // administrators' business role, which gets every template
            // permission, can choose it too.
            'page_manufacturing_manage_business_type',
            'create_product_price::list', 'update_product_price::list',
            'page_assistant_ask_deka',
        ],
    ];

    /** Never granted by a template, whatever a plugin key happens to match. */
    protected const FORBIDDEN_FRAGMENTS = ['_security_', '_role', '_plugin_', 'bypass_', 'impersonate'];

    protected const DESTRUCTIVE_AFFIXES = ['delete_', 'delete_any_', 'force_delete_', 'force_delete_any_', 'restore_', 'restore_any_'];

    protected const VIEW_AFFIXES = ['view_', 'view_any_', 'page_', 'widget_'];

    /**
     * Create every template that does not exist yet.
     *
     * @return list<string> names of the roles created by this call
     */
    public function provision(): array
    {
        $created = [];

        DB::transaction(function () use (&$created): void {
            foreach (self::TEMPLATES as $name => $plugins) {
                $exists = Role::query()
                    ->where('guard_name', 'web')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
                $role->permissions()->sync($this->templatePermissionIds($name, $plugins)->all());
                $created[] = $name;
            }
        });

        $stripped = $this->stripAdminDenied();

        if ($created !== [] || $stripped > 0) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            if (app()->bound(ForkPermissionRegistrar::class)) {
                app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
            }
        }

        return $created;
    }

    /**
     * Remove from the templates every permission a Company Admin may never
     * hold or hand out (force delete, roles, security pages...).
     *
     * Why (CR-3 production check, 2026-11-14): "full" templates carried
     * force_delete_*, which MultiCompanyAdminService::deniesAbility() forbids
     * to Company Admins, so Finance, HR, Sales, Inventory and Logistics
     * Manager never appeared in their role list. This only ever removes
     * those abilities; any other edit made on the Roles screen is kept.
     *
     * @return int permissions removed
     */
    public function stripAdminDenied(): int
    {
        $templateIds = Role::query()
            ->where('guard_name', 'web')
            ->whereIn(DB::raw('LOWER(name)'), array_map('mb_strtolower', array_keys(self::TEMPLATES)))
            ->pluck('id');

        if ($templateIds->isEmpty()) {
            return 0;
        }

        $denied = Permission::query()
            ->get(['id', 'name'])
            ->filter(fn (Permission $permission): bool => app(MultiCompanyAdminService::class)->deniesAbility((string) $permission->name))
            ->pluck('id');

        if ($denied->isEmpty()) {
            return 0;
        }

        return DB::table('role_has_permissions')
            ->whereIn('role_id', $templateIds)
            ->whereIn('permission_id', $denied)
            ->delete();
    }

    /**
     * Give the company administrators' business role every permission a
     * template holds (user, 2026-11-14, after the CR-3 production run).
     *
     * Why: a Company Admin may assign only roles within their own
     * permissions (MultiCompanyAdminService::scopeAssignableRoles). The
     * business role every new administrator receives was narrower than every
     * template, so no administrator could hand out any of them, and their own
     * menu showed 5 of 19 granted modules. Only adds, never removes; the same
     * template filter keeps security, roles, plugins, bypasses and
     * impersonation out. Module switches still decide what a company opens.
     *
     * @return int number of permissions added
     */
    public function coverBusinessRole(?int $roleId): int
    {
        if (! $roleId || ! Role::query()->whereKey($roleId)->exists()) {
            return 0;
        }

        $ids = collect(self::TEMPLATES)
            ->flatMap(fn (array $plugins, string $name): Collection => $this->templatePermissionIds($name, $plugins))
            ->merge($this->permissionIdsFor(self::BUSINESS_ROLE_PLUGINS))
            ->unique();

        $held = DB::table('role_has_permissions')->where('role_id', $roleId)->pluck('permission_id')->map(fn ($id): int => (int) $id);
        $missing = $ids->diff($held)->values();

        if ($missing->isEmpty()) {
            return 0;
        }

        DB::table('role_has_permissions')->insertOrIgnore(
            $missing->map(fn (int $id): array => ['permission_id' => $id, 'role_id' => $roleId])->all()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $missing->count();
    }

    /**
     * @param  array<string, string>  $plugins
     * @return Collection<int, int>
     */
    public function permissionIdsFor(array $plugins): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name'])
            // A plain collection: an empty model collection (a template whose
            // plugins are not installed, e.g. Gate security) stays a model
            // collection after map(), and merging ids into it then fails.
            ->toBase()
            ->filter(fn (Permission $permission): bool => $this->grants($plugins, (string) $permission->name))
            ->map(fn (Permission $permission): int => (int) $permission->getKey())
            ->values();
    }

    /**
     * Everything a template holds: its plugin access levels plus its extras.
     *
     * @param  array<string, string>  $plugins
     * @return Collection<int, int>
     */
    public function templatePermissionIds(string $template, array $plugins): Collection
    {
        return $this->permissionIdsFor($plugins)
            ->merge($this->extraPermissionIdsFor($template))
            ->unique()
            ->values();
    }

    /**
     * A template's extra permissions that exist in this installation. They
     * pass the same filter as everything else a template holds.
     *
     * @return Collection<int, int>
     */
    public function extraPermissionIdsFor(string $template): Collection
    {
        $names = array_values(array_filter(
            self::EXTRA_PERMISSIONS[$template] ?? [],
            fn (string $name): bool => $this->isGrantable($name),
        ));

        if ($names === []) {
            return collect();
        }

        return Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values();
    }

    /**
     * Brings the existing role of that template up to its extra permissions,
     * adding only. Called once per new extra, from a migration, so that a
     * permission later removed on the Roles screen stays removed.
     *
     * @return int permissions added
     */
    public function addExtraPermissions(string $template): int
    {
        $roleId = Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($template)])
            ->value('id');

        $ids = $roleId ? $this->extraPermissionIdsFor($template) : collect();

        if ($ids->isEmpty()) {
            return 0;
        }

        $held = DB::table('role_has_permissions')->where('role_id', $roleId)->pluck('permission_id')->map(fn ($id): int => (int) $id);
        $missing = $ids->diff($held)->values();

        if ($missing->isEmpty()) {
            return 0;
        }

        DB::table('role_has_permissions')->insertOrIgnore(
            $missing->map(fn (int $id): array => ['permission_id' => $id, 'role_id' => (int) $roleId])->all()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $missing->count();
    }

    /**
     * Gives the existing role of a template what it should hold of one
     * plugin's permissions, adding only. Called once, on that plugin's first
     * install, after Shield has generated its rows.
     *
     * Why (2026-12-17): templates are created once, by the deploy sync. The
     * factory templates come with v1.24.0, before anyone installs Water
     * factory, so they were created without its permissions and nothing
     * added them later: a Production operator could not submit a shift.
     * Only names containing the plugin's fragment are added, so a removal of
     * any other permission on the Roles screen stays removed.
     *
     * @return int permissions added
     */
    public function addPluginPermissions(string $template, string $fragment): int
    {
        $roleId = Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($template)])
            ->value('id');

        if (! $roleId || ! isset(self::TEMPLATES[$template])) {
            return 0;
        }

        $ids = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('id', $this->templatePermissionIds($template, self::TEMPLATES[$template])->all())
            ->pluck('name', 'id')
            ->filter(fn (string $name): bool => str_contains($name, $fragment))
            ->keys()
            ->map(fn ($id): int => (int) $id);

        $held = DB::table('role_has_permissions')->where('role_id', $roleId)->pluck('permission_id')->map(fn ($id): int => (int) $id);
        $missing = $ids->diff($held)->values();

        if ($missing->isEmpty()) {
            return 0;
        }

        DB::table('role_has_permissions')->insertOrIgnore(
            $missing->map(fn (int $id): array => ['permission_id' => $id, 'role_id' => (int) $roleId])->all()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $missing->count();
    }

    /** @param  array<string, string>  $plugins */
    public function grants(array $plugins, string $permission): bool
    {
        if (! $this->isGrantable($permission)) {
            return false;
        }

        foreach ($plugins as $plugin => $access) {
            // "_account_" must not match "accounting", so the key is bounded by
            // underscores (or the end, for a few page names).
            if (! preg_match('/_'.preg_quote($plugin, '/').'(_|::|$)/', $permission)) {
                continue;
            }

            return match ($access) {
                self::FULL     => true,
                self::STANDARD => ! $this->startsWithAny($permission, self::DESTRUCTIVE_AFFIXES),
                default        => $this->startsWithAny($permission, self::VIEW_AFFIXES),
            };
        }

        return false;
    }

    protected function isGrantable(string $permission): bool
    {
        // One rule, one place: a template may hold nothing a Company Admin is
        // denied, or no Company Admin can assign it.
        if (app(MultiCompanyAdminService::class)->deniesAbility($permission)) {
            return false;
        }

        foreach (self::FORBIDDEN_FRAGMENTS as $fragment) {
            if (str_contains($permission, $fragment)) {
                return false;
            }
        }

        return true;
    }

    /** @param  list<string>  $prefixes */
    protected function startsWithAny(string $permission, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($permission, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
