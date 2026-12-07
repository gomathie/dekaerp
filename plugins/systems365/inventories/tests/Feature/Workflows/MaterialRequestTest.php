<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\ListMaterialRequests;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\ViewMaterialRequest;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\MaterialRequest;
use Systems365\Inventory\Models\MaterialRequestLine;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\MaterialRequests;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\Order as PurchaseOrder;
use Systems365\Support\Exceptions\CrossCompanyException;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('purchases');

    Package::$plugins = Plugin::all()->keyBy('name');

    InventoryHelper::enableLocations();

    $this->company = InventoryHelper::company();
    $this->user = FilamentHelper::actingAsCompanyUser($this->company, [
        'view_any_inventory_material::request',
        'view_inventory_material::request',
        'create_inventory_material::request',
        'update_inventory_material::request',
        'approve_inventory_material::request',
        'create_purchase_purchase::order',
    ]);

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product();
    $this->destination = InventoryHelper::sublocation($this->warehouse->viewLocation, 'Bench');
});

function materialRequest(float $quantity, ?int $locationId = null): MaterialRequest
{
    $request = MaterialRequest::create([
        'warehouse_id' => test()->warehouse->id,
        'location_id'  => $locationId ?? test()->destination->id,
        'note'         => 'Tools for the bench',
    ]);

    $request->lines()->create([
        'product_id'  => test()->product->id,
        'quantity'    => $quantity,
        'description' => 'Bench tools',
    ]);

    return $request->refresh();
}

function revokePurchases(Company $company): void
{
    $plugin = Plugin::query()->where('name', 'purchases')->firstOrFail();

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->getKey())
        ->delete();

    PluginAccess::flush();
}

it('approves their own material request', function () {
    InventoryHelper::stockUp($this->product, $this->warehouse->lotStockLocation, 10);

    $request = materialRequest(10);
    $service = app(MaterialRequests::class);

    $service->submit($request);
    $approved = $service->approve($request->refresh());

    expect($approved->state)->toBe(MaterialRequestState::FULFILLED)
        ->and($approved->requested_by)->toBe($this->user->id)
        ->and($approved->decided_by)->toBe($this->user->id)
        // Changed on purpose, 2026-12-07 (owner: every document numbered
        // like INV-260411): MR/2026/00001 became MR-260001, and the
        // transfer WH/INT/00001 became WH-INT-260001.
        ->and($approved->name)->toMatch('/^MR-'.now()->format('y').'\d{4}$/')
        ->and($approved->operation->name)->toMatch('/^[^\/]+-'.now()->format('y').'\d{4,}$/')
        ->and($approved->operation->state)->toBe(OperationState::ASSIGNED)
        ->and((float) $approved->operation->moves->first()->product_uom_qty)->toBe(10.0)
        ->and($approved->purchase_order_id)->toBeNull();
});

it('splits stock into a transfer and a draft purchase order', function () {
    InventoryHelper::stockUp($this->product, $this->warehouse->lotStockLocation, 4);

    $vendor = Partner::factory()->create([
        'company_id' => $this->company->id,
    ]);

    $request = materialRequest(10);
    $service = app(MaterialRequests::class);
    $service->submit($request);

    $approved = $service->approve($request->refresh(), $vendor->id);

    $order = PurchaseOrder::withoutGlobalScopes()->findOrFail($approved->purchase_order_id);

    expect($approved->state)->toBe(MaterialRequestState::FULFILLED)
        ->and((float) $approved->lines->first()->transfer_quantity)->toBe(4.0)
        ->and((float) $approved->lines->first()->purchase_quantity)->toBe(6.0)
        ->and((float) $approved->operation->moves->first()->product_uom_qty)->toBe(4.0)
        ->and($order->state)->toBe(OrderState::DRAFT)
        ->and($order->partner_id)->toBe($vendor->id)
        ->and((float) $order->lines->first()->product_qty)->toBe(6.0);
});

it('refuses a missing vendor when a purchase order can be raised', function () {
    InventoryHelper::stockUp($this->product, $this->warehouse->lotStockLocation, 4);

    $request = materialRequest(10);
    $service = app(MaterialRequests::class);
    $service->submit($request);

    try {
        $service->approve($request->refresh());
        $this->fail('A missing vendor was accepted.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['vendor_id'][0])->toBe(__('inventories::material-requests.errors.vendor-required'));
    }

    expect($request->refresh()->state)->toBe(MaterialRequestState::SUBMITTED)
        ->and($request->operation_id)->toBeNull();
});

it('leaves the shortfall unordered when Purchases is off but still transfers the stock', function () {
    InventoryHelper::stockUp($this->product, $this->warehouse->lotStockLocation, 3);
    revokePurchases($this->company);

    $request = materialRequest(10);
    $service = app(MaterialRequests::class);
    $service->submit($request);

    $approved = $service->approve($request->refresh());

    expect($approved->state)->toBe(MaterialRequestState::FULFILLED)
        ->and($approved->purchase_order_id)->toBeNull()
        ->and($approved->unordered_reason)->toBe(__('inventories::material-requests.errors.purchases-unavailable'))
        ->and((float) $approved->operation->moves->first()->product_uom_qty)->toBe(3.0)
        ->and((float) $approved->lines->first()->purchase_quantity)->toBe(7.0);
});

it('refuses a destination inside the warehouse stock', function () {
    $request = materialRequest(1, $this->warehouse->lot_stock_location_id);

    try {
        app(MaterialRequests::class)->submit($request);
        $this->fail('The stock location was accepted as a destination.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['location_id'][0])->toBe(__('inventories::material-requests.errors.location'));
    }
});

it('refuses another company\'s request by id', function () {
    $other = Company::factory()->create();

    FilamentHelper::actingAsCompanyUser($other, [
        'create_inventory_material::request',
        'update_inventory_material::request',
    ]);

    $warehouse = Warehouse::factory()->create([
        'company_id' => $other->id,
    ]);
    $destination = Location::factory()->create([
        'name'         => 'Other bench',
        'type'         => LocationType::INTERNAL,
        'parent_id'    => $warehouse->view_location_id,
        'warehouse_id' => $warehouse->id,
        'company_id'   => $other->id,
    ]);
    $product = InventoryHelper::product(['company_id' => $other->id]);

    $request = MaterialRequest::create([
        'warehouse_id' => $warehouse->id,
        'location_id'  => $destination->id,
    ]);

    $request->lines()->create([
        'product_id' => $product->id,
        'quantity'   => 1,
    ]);

    app(MaterialRequests::class)->submit($request->refresh());

    FilamentHelper::actingAsCompanyUser($this->company, [
        'approve_inventory_material::request',
        'update_inventory_material::request',
    ]);

    try {
        app(MaterialRequests::class)->approve($request->refresh());
        $this->fail('Another company\'s request was approved.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['company'][0])->toBe(__('inventories::material-requests.errors.other-company'));
    }

    expect($request->refresh()->company_id)->toBe($other->id)
        ->and($request->state)->toBe(MaterialRequestState::SUBMITTED);
});

it('refuses a line filed on another company\'s request', function () {
    $other = Company::factory()->create();

    FilamentHelper::actingAsCompanyUser($other, ['create_inventory_material::request']);

    $warehouse = Warehouse::factory()->create([
        'company_id' => $other->id,
    ]);
    $request = MaterialRequest::create([
        'warehouse_id' => $warehouse->id,
        'location_id'  => $warehouse->view_location_id,
    ]);

    FilamentHelper::actingAsCompanyUser($this->company, ['create_inventory_material::request']);

    expect(fn () => MaterialRequestLine::create([
        'material_request_id' => $request->id,
        'product_id'          => $this->product->id,
        'quantity'            => 1,
    ]))->toThrow(CrossCompanyException::class);
});

it('sends a draft for approval from the request page', function () {
    $request = materialRequest(1);

    Livewire::test(ListMaterialRequests::class)
        ->assertOk();

    Livewire::test(ViewMaterialRequest::class, ['record' => $request->getKey()])
        ->callAction('submit')
        ->assertHasNoActionErrors();

    expect($request->refresh()->state)->toBe(MaterialRequestState::SUBMITTED)
        ->and($request->requested_by)->toBe($this->user->id);
});
