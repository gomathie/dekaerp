<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Hands vehicles, drivers and GPS settings from Logistics to the new Fleet
 * module (F0, docs/planned/03-fleet-plan.md; user, 2026-12-10: Fleet is its own
 * module, every plan with Logistics includes it, Logistics depends on it).
 *
 * Why a Logistics migration does this: a plugin's migrations are loaded only
 * once the plugin is installed (PackageServiceProvider). On a server that
 * already runs Logistics, nothing installs Fleet during a deploy, so Fleet's own
 * table would never be created and every company would lose its vehicles menu.
 * Logistics is installed there, so its migrations run, and this one installs
 * Fleet in place: the plugins row, the dependency rows, Fleet's not-yet-run
 * migrations, the per-company switch and GPS settings, the company grants, the
 * billing plans and the role permissions.
 *
 * The tables are not touched: logistics_vehicles, logistics_drivers and
 * logistics_vehicle_types keep their names, and their five migrations keep
 * their file names (now in Fleet), so they stay recorded as run.
 *
 * Idempotent: every step inserts only what is missing. On a fresh install
 * Fleet is installed first (a Logistics dependency) and this finds nothing to
 * do but the copies. Query-builder writes only, so the read-only company guard
 * (model events) is not involved, and no company can block the deploy.
 */
return new class extends Migration
{
    /**
     * Fleet's migrations, in order. Kept here rather than read from
     * FleetServiceProvider::MIGRATIONS so the migration does not depend on the
     * autoloader having been regenerated on the server.
     *
     * @var list<string>
     */
    protected const FLEET_MIGRATIONS = [
        '2026_10_01_000002_create_logistics_vehicle_types_table',
        '2026_10_01_000006_create_logistics_drivers_table',
        '2026_10_01_000007_create_logistics_vehicles_table',
        '2026_10_21_000004_add_location_to_logistics_vehicles_table',
        '2026_10_21_000005_add_telematics_agent_id_to_logistics_vehicles_table',
        '2026_12_10_000001_create_fleet_company_settings_table',
    ];

    /**
     * Permission subjects moved from Logistics to Fleet.
     *
     * @var list<string>
     */
    protected const SUBJECTS = ['vehicle', 'driver', 'vehicle::type'];

    public function up(): void
    {
        if (! Schema::hasTable('plugins')) {
            return;
        }

        $fleetId = $this->installFleetPlugin();

        $this->runFleetMigrations();
        $this->copyCompanySettings();
        $this->grantFleetWhereLogisticsIsGranted($fleetId);
        $this->addFleetToBillingPlans();
        $this->copyPermissions();
    }

    /**
     * Nothing is undone: Fleet's table holds settings people may have changed
     * since, and dropping a plugin row cascades to every company's grant. To go
     * back, uninstall Fleet from the Plugins page after restoring the code.
     */
    public function down(): void
    {
        //
    }

    protected function installFleetPlugin(): int
    {
        $composer = json_decode((string) @file_get_contents(__DIR__.'/../../../fleet/composer.json'), true) ?: [];

        $existing = DB::table('plugins')->where('name', 'fleet')->first();

        if ($existing) {
            $fleetId = (int) $existing->id;

            DB::table('plugins')->where('id', $fleetId)->update([
                'is_installed' => true,
                'is_active'    => true,
                'updated_at'   => now(),
            ]);
        } else {
            $fleetId = (int) DB::table('plugins')->insertGetId([
                'name'         => 'fleet',
                'author'       => $composer['authors'][0]['name'] ?? null,
                'summary'      => $composer['description'] ?? null,
                'description'  => $composer['description'] ?? null,
                'license'      => $composer['license'] ?? null,
                'is_installed' => true,
                'is_active'    => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }

        if (Schema::hasTable('plugin_dependencies')) {
            $ids = DB::table('plugins')->whereIn('name', ['logistics', 'employees'])->pluck('id', 'name');

            $pairs = array_filter([
                isset($ids['logistics']) ? ['plugin_id' => $ids['logistics'], 'dependency_id' => $fleetId] : null,
                isset($ids['employees']) ? ['plugin_id' => $fleetId, 'dependency_id' => $ids['employees']] : null,
            ]);

            foreach ($pairs as $pair) {
                DB::table('plugin_dependencies')->insertOrIgnore($pair);
            }
        }

        return $fleetId;
    }

    protected function runFleetMigrations(): void
    {
        $ran = DB::table('migrations')->whereIn('migration', self::FLEET_MIGRATIONS)->pluck('migration')->all();
        $batch = (int) DB::table('migrations')->max('batch');

        foreach (self::FLEET_MIGRATIONS as $name) {
            if (in_array($name, $ran, true)) {
                continue;
            }

            $migration = require __DIR__.'/../../../fleet/database/migrations/'.$name.'.php';
            $migration->up();

            DB::table('migrations')->insert(['migration' => $name, 'batch' => max($batch, 1)]);
        }
    }

    /**
     * Each company's switch, and its GPS connection, move as they are. The
     * credentials are copied still encrypted (same APP_KEY, same encryption),
     * then cleared from Logistics so they live in one place only.
     */
    protected function copyCompanySettings(): void
    {
        if (! Schema::hasTable('logistics_company_settings') || ! Schema::hasTable('fleet_company_settings')) {
            return;
        }

        $hasTelematics = Schema::hasColumn('logistics_company_settings', 'telematics_provider');
        $existing = DB::table('fleet_company_settings')->pluck('company_id')->all();

        foreach (DB::table('logistics_company_settings')->orderBy('id')->get() as $row) {
            if (in_array($row->company_id, $existing, false)) {
                continue;
            }

            DB::table('fleet_company_settings')->insert([
                'company_id'          => $row->company_id,
                'is_enabled'          => (bool) $row->is_enabled,
                'enabled_at'          => $row->enabled_at,
                'disabled_at'         => $row->disabled_at,
                'enabled_by_id'       => $row->enabled_by_id,
                'telematics_provider' => $hasTelematics ? $row->telematics_provider : null,
                'telematics_server'   => $hasTelematics ? $row->telematics_server : null,
                'telematics_username' => $hasTelematics ? $row->telematics_username : null,
                'telematics_password' => $hasTelematics ? $row->telematics_password : null,
                'telematics_options'  => $hasTelematics ? $row->telematics_options : null,
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        if ($hasTelematics) {
            DB::table('logistics_company_settings')->update([
                'telematics_provider' => null,
                'telematics_server'   => null,
                'telematics_username' => null,
                'telematics_password' => null,
                'telematics_options'  => null,
            ]);
        }
    }

    protected function grantFleetWhereLogisticsIsGranted(int $fleetId): void
    {
        if (! Schema::hasTable('company_plugin')) {
            return;
        }

        $logisticsId = DB::table('plugins')->where('name', 'logistics')->value('id');

        if (! $logisticsId) {
            return;
        }

        $companyIds = DB::table('company_plugin')->where('plugin_id', $logisticsId)->pluck('company_id');

        foreach ($companyIds as $companyId) {
            DB::table('company_plugin')->insertOrIgnore([
                'company_id' => $companyId,
                'plugin_id'  => $fleetId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Every plan and subscription that sells Logistics now also includes Fleet,
     * or the next plan sync would refuse (Logistics depends on Fleet).
     */
    protected function addFleetToBillingPlans(): void
    {
        foreach (['platform_billing_plans', 'platform_billing_subscriptions'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'included_plugins')) {
                continue;
            }

            foreach (DB::table($table)->select(['id', 'included_plugins'])->get() as $row) {
                $plugins = json_decode((string) $row->included_plugins, true);

                if (! is_array($plugins) || ! in_array('logistics', $plugins, true) || in_array('fleet', $plugins, true)) {
                    continue;
                }

                $plugins[] = 'fleet';

                DB::table($table)->where('id', $row->id)->update(['included_plugins' => json_encode(array_values($plugins))]);
            }
        }
    }

    /**
     * A role that could see or edit vehicles in Logistics keeps exactly that in
     * Fleet: each logistics vehicle, driver and vehicle-type permission gets its
     * fleet twin, held by the same roles. The Logistics settings page grants the
     * Fleet settings page. Old names are left for erp:sync-permissions.
     */
    protected function copyPermissions(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_has_permissions')) {
            return;
        }

        $map = [];

        foreach (DB::table('permissions')->get(['id', 'name', 'guard_name']) as $permission) {
            foreach (self::SUBJECTS as $subject) {
                $suffix = '_logistics_'.$subject;

                if (str_ends_with($permission->name, $suffix)) {
                    $map[] = [$permission, substr($permission->name, 0, -strlen($suffix)).'_fleet_'.$subject];

                    break;
                }
            }

            if ($permission->name === 'page_logistics_manage_company_settings') {
                $map[] = [$permission, 'page_fleet_manage_settings'];
            }
        }

        foreach ($map as [$old, $newName]) {
            $newId = DB::table('permissions')
                ->where('name', $newName)
                ->where('guard_name', $old->guard_name)
                ->value('id');

            if (! $newId) {
                $newId = DB::table('permissions')->insertGetId([
                    'name'       => $newName,
                    'guard_name' => $old->guard_name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach (DB::table('role_has_permissions')->where('permission_id', $old->id)->pluck('role_id') as $roleId) {
                DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $newId, 'role_id' => $roleId]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (class_exists(Systems365\Security\PermissionRegistrar::class) && app()->bound(Systems365\Security\PermissionRegistrar::class)) {
            app(Systems365\Security\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        Log::info('Fleet handover: copied role permissions.', ['count' => count($map)]);
    }
};
