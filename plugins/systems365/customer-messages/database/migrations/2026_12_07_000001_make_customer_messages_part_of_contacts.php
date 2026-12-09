<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Security\Services\RoleTemplateProvisioner;

return new class extends Migration
{
    /**
     * Customer messages are part of Contacts for every company (user,
     * 2026-12-07). Two one-time repairs for installations that knew it as a
     * separate module. Global rows only: no company's data is written.
     */
    public function up(): void
    {
        $this->forgetTheModule();
        $this->giveSalesManagersMessages();
    }

    /**
     * Nothing to undo safely: the module row would need its grants back, and
     * a permission given here cannot be told apart from one given by hand.
     */
    public function down(): void {}

    /**
     * A core plugin has no row in `plugins`. One left from when messages
     * were a module (installed, or only listed by "Sync") would stay on the
     * Plugins page with an Install button for a command that no longer
     * exists. Its company grants and dependency rows go with it (cascade);
     * nothing reads them any more.
     */
    protected function forgetTheModule(): void
    {
        if (! Schema::hasTable('plugins')) {
            return;
        }

        DB::table('plugins')->where('name', 'customer-messages')->delete();
    }

    /**
     * The existing "Sales Manager" role may write and send messages, as a
     * new one does through RoleTemplateProvisioner::TEMPLATES. Once, from a
     * migration, so a later removal on the Roles screen survives deploys.
     * Adding only; nothing happens where the role does not exist.
     *
     * The permission rows are made here because `migrate` runs before
     * `erp:sync-permissions` on a deploy: where messages were never
     * installed, Shield has not generated them yet. Shield finds them by
     * name afterwards and makes no second row.
     */
    protected function giveSalesManagersMessages(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $roleId = DB::table('roles')
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(name) = ?', ['sales manager'])
            ->value('id');

        if ($roleId === null) {
            return;
        }

        DB::table('permissions')->insertOrIgnore(array_map(fn (string $name): array => [
            'name'       => $name,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ], CustomerMessageAccess::PERMISSIONS));

        // The template's own filter decides which of them a role may hold
        // (no delete at "standard", nothing a Company Admin is denied).
        $provisioner = app(RoleTemplateProvisioner::class);

        $ids = DB::table('permissions')
            ->where('guard_name', 'web')
            ->whereIn('name', CustomerMessageAccess::PERMISSIONS)
            ->get(['id', 'name'])
            ->filter(fn (object $permission): bool => $provisioner->grants(
                ['customer_message' => RoleTemplateProvisioner::STANDARD],
                (string) $permission->name,
            ))
            ->pluck('id');

        DB::table('role_has_permissions')->insertOrIgnore(
            $ids->map(fn ($id): array => ['permission_id' => (int) $id, 'role_id' => (int) $roleId])->all()
        );

        // Two registrars keep separate caches (AGENTS.md): flush both.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (app()->bound(ForkPermissionRegistrar::class)) {
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
