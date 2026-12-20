<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Systems365\Manufacturing\Models\Order;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../../Helpers/ManufacturingHelper.php';

/**
 * `GET manufacturing/orders` for the mobile app (2026-12-18): today's work
 * for a factory phone. Read through the order policy and the company scope,
 * so the app sees what the web list shows and nothing of another company.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('manufacturing');
    Package::$plugins = Plugin::all()->keyBy('name');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    ManufacturingHelper::actingAsAdmin();

    $this->company = ManufacturingHelper::company();
    $this->warehouse = InventoryHelper::warehouse();
    $this->finished = ManufacturingHelper::product(['name' => 'Sachet water 500 ml']);
});

function apiOrder(array $attributes = []): Order
{
    $order = ManufacturingHelper::order(test()->warehouse, test()->finished, null, 120);

    // Set without the model's hooks: the test is about what is listed.
    DB::table('manufacturing_orders')->where('id', $order->id)->update($attributes + ['started_at' => now()]);

    return $order->refresh();
}

function actingAsFactoryReader(array $permissions = ['view_any_manufacturing_order'], PermissionType $sees = PermissionType::GLOBAL): void
{
    // The helper's user sees only their own records; real users see the
    // whole company by default, so that is what most cases use.
    CompanyHelper::actingAsCompanyUser(test()->company, $permissions)
        ->forceFill(['resource_permission' => $sees])
        ->saveQuietly();
}

function listOrders(string $query = ''): TestResponse
{
    return test()->withHeaders(['X-Company-Id' => (string) test()->company->id])
        ->getJson(route('admin.api.v1.manufacturing.orders.index').$query);
}

it('lists the orders scheduled today with their product, quantities and unit', function (): void {
    $today = apiOrder(['state' => 'confirmed', 'quantity_producing' => 40]);
    apiOrder(['started_at' => now()->addDays(2)]);
    apiOrder(['started_at' => now()->subDays(3)]);

    actingAsFactoryReader();

    listOrders('?filter[scheduled]=today')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $today->id)
        ->assertJsonPath('data.0.reference', $today->name)
        ->assertJsonPath('data.0.product.id', $this->finished->id)
        ->assertJsonPath('data.0.product.name', 'Sachet water 500 ml')
        ->assertJsonPath('data.0.quantity', 120)
        ->assertJsonPath('data.0.quantity_done', 40)
        ->assertJsonPath('data.0.uom', $today->uom->name)
        ->assertJsonPath('data.0.state', 'confirmed')
        ->assertJsonPath('data.0.components', [])
        ->assertJsonStructure(['data' => [['scheduled_at']], 'links', 'meta']);
});

it('lists the planned raw materials of each order with their quantity and unit', function (): void {
    $preform = ManufacturingHelper::product(['name' => 'Sachet film']);
    $bom = ManufacturingHelper::bom($this->finished, [[$preform, 2]]);
    $order = ManufacturingHelper::order($this->warehouse, $this->finished, $bom, 10);

    DB::table('manufacturing_orders')->where('id', $order->id)->update(['started_at' => now()]);

    actingAsFactoryReader();

    $components = listOrders('?filter[scheduled]=today')->assertOk()->json('data.0.components');

    expect($components)->toHaveCount(1)
        ->and($components[0]['product_id'])->toBe($preform->id)
        ->and($components[0]['name'])->toBe('Sachet film')
        ->and($components[0]['uom'])->toBe($preform->uom->name)
        ->and($components[0]['quantity'])->toEqual(20);
});

it('filters by state and by a given day', function (): void {
    $confirmed = apiOrder(['state' => 'confirmed']);
    $progress = apiOrder(['state' => 'progress']);
    apiOrder(['state' => 'done']);
    $tomorrow = apiOrder(['state' => 'confirmed', 'started_at' => now()->addDay()]);

    actingAsFactoryReader();

    $ids = collect(listOrders('?filter[state]=confirmed,progress&filter[scheduled]=today')->assertOk()->json('data'))->pluck('id');

    expect($ids->all())->toEqualCanonicalizing([$confirmed->id, $progress->id]);

    listOrders('?filter[scheduled]='.now()->addDay()->toDateString())
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $tomorrow->id);
});

it('refuses a day it cannot read', function (): void {
    actingAsFactoryReader();

    listOrders('?filter[scheduled]=yesterday-ish')->assertStatus(400);
});

it('never lists another company\'s orders', function (): void {
    $ours = apiOrder();
    $theirs = apiOrder();

    DB::table('manufacturing_orders')->where('id', $theirs->id)->update([
        'company_id' => CompanyHelper::asNobody(fn () => Company::factory()->create())->id,
    ]);

    actingAsFactoryReader();

    $ids = collect(listOrders()->assertOk()->json('data'))->pluck('id');

    expect($ids)->toContain($ours->id)->not->toContain($theirs->id);
});

it('lists only their own orders to someone restricted to their own records', function (): void {
    apiOrder();

    actingAsFactoryReader(sees: PermissionType::INDIVIDUAL);

    listOrders()->assertOk()->assertJsonCount(0, 'data');
});

it('refuses someone without the manufacturing order permission', function (): void {
    apiOrder();

    actingAsFactoryReader(['view_any_inventory_operation']);

    listOrders()->assertForbidden();
});

it('refuses once the company no longer has the Manufacturing module', function (): void {
    apiOrder();

    actingAsFactoryReader();

    DB::table('company_plugin')
        ->where('company_id', $this->company->id)
        ->where('plugin_id', Plugin::query()->where('name', 'manufacturing')->value('id'))
        ->delete();
    PluginAccess::flush();

    listOrders()->assertForbidden();
});

it('lets a read-only token list orders', function (): void {
    apiOrder();

    actingAsFactoryReader();
    Sanctum::actingAs(auth()->user(), ['read']);

    listOrders()->assertOk();
});
