<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages\EditScrap;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ScrapResource\Pages\ViewScrap;
use Systems365\Inventory\Models\Scrap;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * UF-044r: the Validate button on a scrap was hidden by state only, so a
 * user who could only view scraps could validate one and take stock out.
 * It now asks the scrap's update policy, which hides the button and refuses
 * a crafted Livewire call; the API already did.
 */
beforeEach(function () {
    foreach (['products', 'inventories'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function draftScrapForPermissions(): Scrap
{
    InventoryHelper::actingAsAdmin();

    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();

    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 10);

    return InventoryHelper::scrap($product, $warehouse->lotStockLocation, InventoryHelper::scrapLocation(), 3);
}

it('hides validate from a view-only user and refuses a crafted validate', function () {
    $scrap = draftScrapForPermissions();

    FilamentHelper::actingAs(['view_any_inventory_scrap', 'view_inventory_scrap']);

    Livewire::test(ViewScrap::class, ['record' => $scrap->id])
        ->assertActionHidden('validate')
        ->call('mountAction', 'validate')
        ->call('callMountedAction');

    expect($scrap->refresh()->state)->toBe(ScrapState::DRAFT);
});

it('lets a user who may update scraps validate one from the view page', function () {
    $scrap = draftScrapForPermissions();

    FilamentHelper::actingAs(['view_any_inventory_scrap', 'view_inventory_scrap', 'update_inventory_scrap']);

    Livewire::test(ViewScrap::class, ['record' => $scrap->id])
        ->assertActionVisible('validate')
        ->callAction('validate');

    expect($scrap->refresh()->state)->toBe(ScrapState::DONE);
});

it('offers validate on the edit page to a user who may update scraps', function () {
    $scrap = draftScrapForPermissions();

    FilamentHelper::actingAs(['view_any_inventory_scrap', 'view_inventory_scrap', 'update_inventory_scrap']);

    Livewire::test(EditScrap::class, ['record' => $scrap->id])
        ->assertActionVisible('validate');
});
