<?php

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

it('probes update quantity', function () {
    $company = InventoryHelper::company();
    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_inventory_product', 'view_inventory_product', 'update_inventory_product',
    ]);
    $product = InventoryHelper::product(['company_id' => $company->id]);
    $t = Livewire::test(EditProduct::class, ['record' => $product->getKey()]);
    $action = $t->instance()->getAction('updateQuantity');
    fwrite(STDERR, "PROBE url=".var_export($action?->getUrl(), true)." visible=".var_export($action?->isVisible(), true)." disabled=".var_export($action?->isDisabled(), true)." auth=".var_export($action?->isAuthorized(), true)." click=".var_export($action?->isLivewireClickHandlerEnabled(), true)."\n");
    $t->mountAction('updateQuantity');
    fwrite(STDERR, "PROBE mounted=".json_encode($t->get('mountedActions'))."\n");
    $t->callAction('updateQuantity', data: ['quantity' => 9]);
    fwrite(STDERR, "PROBE errors=".json_encode($t->errors()->toArray())." onhand=".InventoryHelper::onHand($product, $this->stock)."\n");
    expect(true)->toBeTrue();
});
