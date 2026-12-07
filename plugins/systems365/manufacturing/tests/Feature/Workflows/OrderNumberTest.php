<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/ManufacturingHelper.php';

/**
 * Owner decision, 2026-12-07: "INV-260411 where the 26 is the year", for
 * every document. Manufacturing orders were MO-00012, with no year; they
 * are now MO-260012.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('manufacturing');

    foreach (['inventories', 'manufacturing'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    ManufacturingHelper::actingAsAdmin();
});

it('numbers a manufacturing order MO, the two-digit year and a counter of four digits', function () {
    $warehouse = InventoryHelper::warehouse();
    $finished = ManufacturingHelper::product();
    $bom = ManufacturingHelper::bom($finished, [[ManufacturingHelper::product(), 2]]);

    $first = ManufacturingHelper::order($warehouse, $finished, $bom, 1);
    $second = ManufacturingHelper::order($warehouse, $finished, $bom, 1);

    $pattern = '/^MO-'.now()->format('y').'\d{4,}$/';

    expect($first->name)->toMatch($pattern)
        ->and($second->name)->toMatch($pattern)
        ->and((int) substr($second->name, 5))->toBe((int) substr($first->name, 5) + 1);
});
