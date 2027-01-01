<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\Logistics\Services\CompanyProvisioner as LogisticsProvisioner;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Settings\UserSettings;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Services\CompanyProvisioner as FactoryProvisioner;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/FilamentHelper.php';

/**
 * Shared set-up of the demo:populate tests: the modules company #10 has,
 * and a business role like production's.
 *
 * @param  list<string>  $extraPlugins
 */
function demoSetUp(array $extraPlugins = []): void
{
    // Installing every module through its real install command (full
    // shield:generate each) plus a whole populate run passed the image's
    // 300-second limit, which stops the run with no failing assertion.
    set_time_limit(0);

    foreach ([...$extraPlugins, 'accounts', 'invoices', 'sales', 'purchases', 'inventories', 'water-factory', 'employees', 'attendances', 'time-off', 'projects', 'timesheets', 'maintenance', 'recruitments', 'procedures'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);
    }

    config(['app.inventory_auto_warehouse' => true, 'app.url' => 'https://demo-test.example.com']);
    Mail::fake();
    PluginAccess::flush();
    LogisticsAccess::flush();
    WaterFactoryAccess::flush();

    app(CompanyAdminRoleProvisioner::class)->provision();

    // Production's business role holds every template permission; the
    // stand-in holds every non-platform permission.
    $business = Role::query()->firstOrCreate(['name' => 'Business Administrator', 'guard_name' => 'web']);
    $business->syncPermissions(Permission::query()->where('guard_name', 'web')->where('name', 'not like', 'bypass_%')->get());
    settings(UserSettings::class)->company_admin_business_role_id = $business->getKey();
    settings(UserSettings::class)->save();
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(Systems365\Security\PermissionRegistrar::class)->forgetCachedPermissions();
}

function demoCompany(): Company
{
    $company = CompanyHelper::company(['name' => 'Northstar Group Ltd']);

    // As in production: Logistics, Fleet and the water factory are on,
    // with every factory part.
    app(LogisticsProvisioner::class)->enable($company);
    app(FactoryProvisioner::class)->enable($company);
    WaterFactoryAccess::flush();
    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    // The material check needs a warehouse, as company #10 has.
    app(CompanyWarehouseProvisioner::class)->provision($company);
    app(FlowSetup::class)->apply($company, [
        'gate_sales'     => true, 'truck_deliveries' => true, 'bagger_register' => true,
        'material_check' => true, 'security_collections' => true, 'day_close' => true,
    ]);
    Auth::guard('web')->logout();

    return $company;
}
