<?php

use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource as CustomerInvoiceResource;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Filament\Clusters\Orders\Pages\DirectSale;
use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource\Pages\ListOrders;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

beforeEach(function () {
    foreach (['inventories', 'sales', 'accounts', 'invoices'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');
    PluginAccess::flush();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

/**
 * @return array<string, string> label => url of the Orders cluster's sub-navigation
 */
function salesMenuItems(): array
{
    $items = [];

    foreach (Livewire::test(ListOrders::class)->instance()->getSubNavigation() as $entry) {
        foreach ($entry instanceof NavigationGroup ? $entry->getItems() : [$entry] as $item) {
            if ($item instanceof NavigationItem) {
                $items[$item->getLabel()] = $item->getUrl();
            }
        }
    }

    return $items;
}

/**
 * User, 2026-12-11: "direct sale too can come to the sales page". The menu
 * item opens the same direct-sale invoice form as the Orders list button,
 * for exactly the people who may create a customer invoice.
 */
it('shows direct sale in the sales menu and opens the direct-sale invoice form', function () {
    SaleHelper::actingAsAdmin();

    $items = salesMenuItems();

    expect($items)->toHaveKey('Direct sale')
        ->and($items['Direct sale'])->toBe(CustomerInvoiceResource::getUrl('create', ['direct_sale' => 1]))
        ->and(DirectSale::getNavigationUrl())->toBe(CustomerInvoiceResource::getUrl('create', ['direct_sale' => 1]));
});

it('leaves direct sale out of the sales menu for someone who may not create invoices', function () {
    FilamentHelper::actingAs(['view_any_sale_order']);

    expect(DirectSale::canAccess())->toBeFalse()
        ->and(salesMenuItems())->not->toHaveKey('Direct sale');
});
