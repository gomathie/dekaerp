<?php

use App\Support\Demo\DemoPopulator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systems365\Account\Models\Expense;
use Systems365\Account\Models\Move;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\CompanyProvisioner as LogisticsProvisioner;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Purchase\Models\Order as PurchaseOrder;
use Systems365\Sale\Models\Order as SaleOrder;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Settings\UserSettings;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\CompanyProvisioner as FactoryProvisioner;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../plugins/systems365/support/tests/Helpers/FilamentHelper.php';

/**
 * demo:populate (owner decision 2026-12-26): a demo company filled through
 * the services, idempotent, other companies untouched, and a demo login that
 * belongs to that company only and holds no platform role.
 */
beforeEach(function (): void {
    foreach (['accounts', 'invoices', 'sales', 'purchases', 'inventories', 'water-factory', 'employees', 'attendances', 'time-off', 'projects', 'timesheets', 'maintenance', 'recruitments', 'procedures'] as $plugin) {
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
    app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    app(Systems365\Security\PermissionRegistrar::class)->forgetCachedPermissions();
});

function demoCompany(): Systems365\Support\Models\Company
{
    $company = CompanyHelper::company(['name' => 'Northstar Group Ltd']);

    // As in production: Logistics, Fleet and the water factory are on,
    // with every factory part.
    app(LogisticsProvisioner::class)->enable($company);
    app(FactoryProvisioner::class)->enable($company);
    WaterFactoryAccess::flush();
    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    // The material check needs a warehouse, as company #10 has.
    app(Systems365\Inventory\Services\CompanyWarehouseProvisioner::class)->provision($company);
    app(FlowSetup::class)->apply($company, [
        'gate_sales' => true, 'truck_deliveries' => true, 'bagger_register' => true,
        'material_check' => true, 'security_collections' => true, 'day_close' => true,
    ]);
    Auth::guard('web')->logout();

    return $company;
}

/** @return array<string, int> */
function demoCounts(int $companyId): array
{
    return [
        'contacts'   => Partner::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'sales'      => SaleOrder::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'moves'      => Move::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'purchases'  => PurchaseOrder::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'expenses'   => Expense::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'shifts'     => Shift::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'vehicles'   => Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'fuel'       => FuelEntry::withoutGlobalScopes()->whereIn('vehicle_id', Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->pluck('id'))->count(),
        'documents'  => Document::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'shipments'  => Shipment::withoutGlobalScopes()->where('company_id', $companyId)->count(),
        'employees'  => Employee::withoutGlobalScopes()->where('company_id', $companyId)->count(),
    ];
}

it('fills every section through the services, then adds nothing on a second run', function (): void {
    // Made first: no one is signed in yet, so it is not a cross-company write.
    $other = CompanyHelper::company();
    $company = demoCompany();
    $otherBefore = demoCounts($other->id);

    $report = app(DemoPopulator::class)->run($company);

    $failed = collect($report)->filter(fn (array $row): bool => $row['status'] === 'failed');
    expect($failed->all())->toBe([]);

    $first = demoCounts($company->id);

    expect($first['contacts'])->toBeGreaterThanOrEqual(23)
        ->and($first['sales'])->toBeGreaterThanOrEqual(15)
        ->and($first['purchases'])->toBe(8)
        ->and($first['expenses'])->toBe(10)
        ->and($first['shifts'])->toBe(8)
        ->and($first['vehicles'])->toBe(7)
        ->and($first['fuel'])->toBe(30)
        ->and($first['shipments'])->toBe(16)
        ->and($first['employees'])->toBeGreaterThanOrEqual(12)
        ->and(Move::withoutGlobalScopes()->where('company_id', $company->id)->where('reference', 'DEMO-OPENING')->where('state', 'posted')->exists())->toBeTrue()
        ->and(TelematicsRun::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0);

    // Six months of invoices, so the overview charts have several months.
    $months = Move::withoutGlobalScopes()->where('company_id', $company->id)->where('move_type', 'out_invoice')
        ->where('state', 'posted')->pluck('invoice_date')->map(fn ($date) => substr((string) $date, 0, 7))->unique();
    expect($months->count())->toBeGreaterThanOrEqual(4);

    $second = app(DemoPopulator::class)->run($company);

    expect(collect($second)->filter(fn (array $row): bool => $row['status'] === 'failed')->all())->toBe([])
        ->and(demoCounts($company->id))->toBe($first)
        ->and(demoCounts($other->id))->toBe($otherBefore);
});

it('makes a demo login that belongs to the demo company only and holds no platform role', function (): void {
    $company = demoCompany();
    $populator = app(DemoPopulator::class);

    $populator->run($company, null, ['user']);
    $populator->run($company, null, ['user']);

    $users = Systems365\Security\Models\User::query()->where('email', 'demo@demo-test.example.com')->get();
    expect($users)->toHaveCount(1);

    $user = $users->first();

    expect($user->allowedCompanies()->pluck('companies.id')->all())->toBe([$company->id])
        ->and((int) $user->default_company_id)->toBe($company->id)
        ->and($user->isSuperAdmin())->toBeFalse()
        ->and($user->isCompanyAdmin($company->id))->toBeTrue()
        ->and($user->roles()->get()->contains(fn (Role $role): bool => $role->isSystemRole() || $role->isSuperAdminRole() || $role->isMultiCompanyAdminRole()))->toBeFalse()
        ->and(DB::table('company_membership_roles')->where('user_id', $user->id)->where('company_id', '!=', $company->id)->exists())->toBeFalse();
});

it('refuses to grant modules without a Super Admin', function (): void {
    $company = demoCompany();
    $report = app(DemoPopulator::class)->run($company, null, ['grants']);

    expect($report['grants']['status'])->toBe('skipped');
});
