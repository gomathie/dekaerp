<?php

use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource\Pages\CreateWarehouse;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function () {
    foreach (['products', 'accounts', 'inventories'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

/**
 * U60 (2026-11-22): the address "+" opened a dialog whose button read
 * "Create", like the warehouse form's own, so the page showed two "Create"
 * buttons. The dialog is now "New address" with "Add address".
 */
it('names the warehouse address dialog new address, with an add address button', function () {
    FilamentHelper::actingAs(['view_any_inventory_warehouse', 'create_inventory_warehouse', 'create_partner_partner']);

    $lang = 'inventories::filament/clusters/configurations/resources/warehouse.form.sections.general.fields.';

    Livewire::test(CreateWarehouse::class)
        ->assertActionExists(
            TestAction::make('createOption')->schemaComponent('partner_address_id', 'form'),
            fn (Action $action): bool => $action->getModalHeading() === __($lang.'address-new')
                && $action->getModalSubmitActionLabel() === __($lang.'address-save'),
        );
});
