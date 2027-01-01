<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Barcode\Livewire\Operation as BarcodeOperation;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Operation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Packaging;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * UF-053 (upstream #1779, #1780): on the barcode screen one scan set a line
 * to its whole expected quantity, and Validate with nothing counted shipped
 * everything reserved. A scan now counts one unit (or a packaging's
 * quantity), and Validate needs something counted.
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

/**
 * @return array{0: Operation, 1: int}
 */
function barcodeReceipt(): array
{
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();
    $product->forceFill(['barcode' => 'UF053-'.$product->id])->save();

    $receipt = InventoryHelper::receipt($warehouse, [[$product, 5]]);

    Inventory::confirmTransfer($receipt);
    InventoryHelper::pick($receipt->refresh()->moves->first(), 5);

    $receipt = Operation::withoutGlobalScopes()->find($receipt->id);

    return [$receipt, (int) $receipt->moveLines()->value('id')];
}

function barcodeEditor(): void
{
    FilamentHelper::actingAs(['view_any_inventory_receipt', 'view_inventory_receipt', 'update_inventory_receipt']);
}

it('counts one unit per scan instead of the whole line', function () {
    [$receipt, $lineId] = barcodeReceipt();
    barcodeEditor();
    $barcode = $receipt->moveLines()->first()->product->barcode;

    Livewire::test(BarcodeOperation::class, ['operationType' => $receipt->operationType, 'operation' => $receipt])
        ->set('barcode', $barcode)->call('scan')
        ->assertSet("countedMoveLineQuantities.{$lineId}", 1.0)
        ->set('barcode', $barcode)->call('scan')
        ->assertSet("countedMoveLineQuantities.{$lineId}", 2.0);
});

it('counts a packaging scan as the packaging quantity, never above the line', function () {
    [$receipt, $lineId] = barcodeReceipt();
    barcodeEditor();
    $product = $receipt->moveLines()->first()->product;

    Packaging::query()->create([
        'name'       => 'Box of 3',
        'qty'        => 3,
        'product_id' => $product->id,
        'barcode'    => 'UF053-BOX-'.$product->id,
        'company_id' => $product->company_id,
    ]);

    Livewire::test(BarcodeOperation::class, ['operationType' => $receipt->operationType, 'operation' => $receipt])
        ->set('barcode', 'UF053-BOX-'.$product->id)->call('scan')
        ->assertSet("countedMoveLineQuantities.{$lineId}", 3.0)
        ->set('barcode', 'UF053-BOX-'.$product->id)->call('scan')
        ->assertSet("countedMoveLineQuantities.{$lineId}", 5.0);
});

it('refuses to validate when nothing has been counted', function () {
    [$receipt] = barcodeReceipt();
    barcodeEditor();

    Livewire::test(BarcodeOperation::class, ['operationType' => $receipt->operationType, 'operation' => $receipt])
        ->call('executeAction', 'validate')
        ->assertSet('notice', __('barcode::app.actions.nothing-counted'));

    expect($receipt->refresh()->state)->not->toBe(OperationState::DONE);
});

it('validates once the line has been counted', function () {
    [$receipt, $lineId] = barcodeReceipt();
    barcodeEditor();

    Livewire::test(BarcodeOperation::class, ['operationType' => $receipt->operationType, 'operation' => $receipt])
        ->call('setMoveLineQuantity', $lineId, 5)
        ->call('executeAction', 'validate');

    expect($receipt->refresh()->state)->toBe(OperationState::DONE);
});
