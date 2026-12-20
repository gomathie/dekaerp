<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\BillsOfMaterialResource\Pages\CreateBillOfMaterial;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/ManufacturingHelper.php';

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
});

/**
 * Sentry DEKAERP-B: the line table wrote the Alpine scope of each cell by hand,
 * without the field key Filament 5.12 reads. Every search in a line then asked
 * the server for a field with no name and answered "The options could not be
 * loaded", so no bill of materials could be made.
 */
it('gives every field of a line its key so its picker can search', function () {
    ManufacturingHelper::actingAsAdmin();

    $html = Livewire::test(CreateBillOfMaterial::class)
        ->set('data.lines', ['line1' => ['product_id' => null, 'quantity' => 1, 'uom_id' => null]])
        ->html();

    preg_match_all('/<td\s[^>]*filamentSchemaComponent\(([^>]*)\)"/', $html, $cells);

    $scopes = collect($cells[1])->map(fn (string $scope): string => str_replace('\u0022', '"', html_entity_decode($scope)));

    expect($scopes)->not->toBeEmpty();

    foreach (['product_id', 'quantity', 'uom_id'] as $field) {
        expect($scopes->contains(fn (string $scope): bool => str_contains($scope, '"key":"form.lines.line1.'.$field.'"')))
            ->toBeTrue("The {$field} cell has no key: ".$scopes->implode(' | '));
    }
});
