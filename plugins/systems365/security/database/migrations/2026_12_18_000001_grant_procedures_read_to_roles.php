<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Models\Role;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;

return new class extends Migration
{
    /**
     * Read access to procedures for the roles that already exist (plan 14
     * D-SOP-14: readers are everyone). New templates get it from
     * RoleTemplateProvisioner::TEMPLATES. Run once, so a later removal on the
     * Roles screen survives every deploy. Adding only.
     *
     * Names, not Procedures classes: security must not reference an optional
     * plugin, and `migrate` runs before the plugin is installed (the owner
     * installs it from the Plugins page). The permission rows are created
     * here for that reason; Shield finds them by name later and adds none.
     *
     * Read-only companies: roles and permissions are installation-wide rows,
     * written by query with no model events, so no company's data is touched
     * and CompanyReadOnlyWriteGuard has nothing to refuse.
     */
    protected const PERMISSIONS = [
        'view_any_procedure_procedure',
        'view_procedure_procedure',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->where('guard_name', 'web')
            // System roles are installation staff: Admin is given every
            // permission by erp:sync-permissions, the others bypass by role.
            ->whereNotIn(DB::raw('LOWER(name)'), Role::getSystemRoleNames())
            // The Company Admin role holds no business permission by design
            // (CompanyAdminRoleProvisioner); administrators reach procedures
            // through their business role and ProceduresAccess.
            ->whereRaw('LOWER(name) <> ?', [mb_strtolower(Role::COMPANY_ADMIN)])
            ->pluck('id');

        if ($roleIds->isEmpty()) {
            return;
        }

        DB::table('permissions')->insertOrIgnore(array_map(fn (string $name): array => [
            'name'       => $name,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ], self::PERMISSIONS));

        $permissionIds = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', self::PERMISSIONS)
            ->pluck('id');

        DB::table('role_has_permissions')->insertOrIgnore(
            $roleIds->crossJoin($permissionIds)
                ->map(fn (array $pair): array => ['role_id' => (int) $pair[0], 'permission_id' => (int) $pair[1]])
                ->all()
        );

        // Two registrars keep separate caches (AGENTS.md): flush both.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    /**
     * Nothing to undo safely: the grant cannot be told apart from one an
     * administrator gave by hand.
     */
    public function down(): void {}
};
