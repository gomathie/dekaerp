<?php

use Filament\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\OrderPointTrigger;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Pages\EditProduct;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\ProductStock;
use Systems365\Inventory\Settings\OperationSettings;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Category;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Stock fields under "Track inventory" (TRACE365, user 2026-11-30): opening
 * stock, stock on hand with its value, and a reorder minimum.
 */
beforeEach(function () {
    foreach (['products', 'inventories', 'accounts'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    InventoryHelper::warehouse();

    // Stock goes to the company's first warehouse, as Update quantity has
    // always done; the test bootstrap may hold more than one.
    $this->stock = Warehouse::query()->where(owned_by_company(InventoryHelper::company()->id))->firstOrFail()->lotStockLocation;
});

it('books opening stock as an inventory adjustment, never a bare quantity', function () {
    InventoryHelper::actingAsAdmin();
    $product = InventoryHelper::product(['cost' => 12]);

    app(ProductStock::class)->setOnHand($product, 15);

    $adjustment = Move::query()
        ->where('product_id', $product->id)
        ->whereHas('sourceLocation', fn ($query) => $query->where('type', LocationType::INVENTORY))
        ->first();

    expect(InventoryHelper::onHand($product, $this->stock))->toBe(15.0)
        ->and($adjustment)->not->toBeNull()
        ->and((float) $adjustment->product_uom_qty)->toBe(15.0);
});

it('creates, changes and removes the reorder minimum from one rule', function () {
    InventoryHelper::actingAsAdmin();
    $product = InventoryHelper::product();
    $stock = app(ProductStock::class);

    $stock->setReorderMinimum($product, 5);
    $point = OrderPoint::withoutGlobalScopes()->where('product_id', $product->id)->sole();

    expect((float) $point->product_min_qty)->toBe(5.0)
        ->and($point->trigger)->toBe(OrderPointTrigger::MANUAL)
        ->and($point->location_id)->toBe($this->stock->id)
        ->and($stock->reorderMinimum($product))->toBe(5.0);

    $stock->setReorderMinimum($product, 8);

    expect(OrderPoint::withoutGlobalScopes()->whereNull('deleted_at')->where('product_id', $product->id)->count())->toBe(1)
        ->and($stock->reorderMinimum($product))->toBe(8.0);

    $stock->setReorderMinimum($product, null);

    expect(OrderPoint::withoutGlobalScopes()->whereNull('deleted_at')->where('product_id', $product->id)->exists())->toBeFalse()
        ->and($stock->reorderMinimum($product))->toBeNull();
});

it('shows stock with its value and saves the reorder minimum on the product form', function () {
    $company = InventoryHelper::company();
    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_inventory_product', 'view_inventory_product', 'update_inventory_product',
    ]);

    $product = InventoryHelper::product(['cost' => 10, 'company_id' => $company->id]);
    app(ProductStock::class)->setOnHand($product, 4);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertFormFieldVisible('reorder_minimum')
        ->assertFormFieldHidden('opening_quantity')
        ->assertSee('40.00')
        ->fillForm(['reorder_minimum' => 3])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ProductStock::class)->reorderMinimum($product))->toBe(3.0);
});

it('sets stock from Update quantity through the same rule', function () {
    $company = InventoryHelper::company();
    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_inventory_product', 'view_inventory_product', 'update_inventory_product',
    ]);

    $product = InventoryHelper::product(['company_id' => $company->id]);

    // The modal only exists while packages, locations and lots are off; with
    // any of them on, the button links to the Quantities page instead.
    // Filament 5.7 still ran the modal from a test when the link was set;
    // 5.12 does not (UF-042), so the test now states the settings it needs.
    foreach ([
        [OperationSettings::class, 'enable_packages'],
        [WarehouseSettings::class, 'enable_locations'],
        [TraceabilitySettings::class, 'enable_lots_serial_numbers'],
    ] as [$class, $switch]) {
        $settings = app($class);
        $settings->{$switch} = false;
        $settings->save();
    }

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertActionExists('updateQuantity', checkActionUsing: fn (Action $action): bool => blank($action->getUrl()))
        ->callAction('updateQuantity', data: ['quantity' => 9]);

    expect(InventoryHelper::onHand($product, $this->stock))->toBe(9.0);
});

it('books opening stock when a new tracked product is created from the form', function () {
    // The field is not a column: it is saved after the product exists. A
    // test through the real create page proves that save path runs.
    $company = InventoryHelper::company();
    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_inventory_product', 'view_inventory_product', 'create_inventory_product', 'update_inventory_product',
    ]);

    $uom = InventoryHelper::unitsUom();
    $category = Category::query()->withoutGlobalScopes()
        ->where(fn ($query) => $query->where('company_id', $company->id)->orWhereNull('company_id'))
        ->firstOrFail();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name'             => 'Opening stock widget',
            'type'             => ProductType::GOODS->value,
            'category_id'      => $category->id,
            'company_id'       => $company->id,
            'uom_id'           => $uom->id,
            'uom_po_id'        => $uom->id,
            'price'            => 20,
            'cost'             => 7,
            'is_storable'      => true,
            'opening_quantity' => 6,
            'reorder_minimum'  => 2,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::query()->where('name', 'Opening stock widget')->sole();

    expect(InventoryHelper::onHand($product, $this->stock))->toBe(6.0)
        ->and(app(ProductStock::class)->reorderMinimum($product))->toBe(2.0);
});
