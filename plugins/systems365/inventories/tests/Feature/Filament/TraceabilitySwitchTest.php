<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Settings\Pages\ManageTraceability;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Lots & serial numbers (Blue Springs, 2027-01-02): the page refused every
 * save while a lot-tracked product existed, switching lots on included, so a
 * company whose products were created lot-tracked never saw a lot field.
 * Only switching off is refused now.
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
});

it('switches lots on while lot-tracked products exist, and still refuses switching them off', function () {
    InventoryHelper::actingAsAdmin();

    $settings = app(TraceabilitySettings::class);
    $settings->enable_lots_serial_numbers = false;
    $settings->save();

    InventoryHelper::product(['tracking' => ProductTracking::LOT]);

    Livewire::test(ManageTraceability::class)
        ->set('data.enable_lots_serial_numbers', true)
        ->call('save');

    expect(app(TraceabilitySettings::class)->refresh()->enable_lots_serial_numbers)->toBeTrue();

    Livewire::test(ManageTraceability::class)
        ->set('data.enable_lots_serial_numbers', false)
        ->call('save');

    expect(app(TraceabilitySettings::class)->refresh()->enable_lots_serial_numbers)->toBeTrue();
});
