<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Barcode\Livewire\Operation as BarcodeOperation;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Operations\Actions as OperationActions;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Pages\ViewReceipt;
use Systems365\Inventory\Models\Operation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * UF-040 (upstream #1789, #1776): Validate and Cancel on a transfer were
 * hidden only by state, and the barcode screen asked no permission at all,
 * so a user who could only view receipts could receive goods. Both now need
 * the transfer's update permission (`Operation::mayBeProcessedBy()`).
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

function readyReceipt(): Operation
{
    $warehouse = InventoryHelper::warehouse();
    $receipt = InventoryHelper::receipt($warehouse, [[InventoryHelper::product(), 5]]);

    Inventory::confirmTransfer($receipt);
    InventoryHelper::pick($receipt->refresh()->moves->first(), 5);

    return $receipt->refresh();
}

it('hides validate and cancel from a user who may only view the receipt', function () {
    $receipt = readyReceipt();

    FilamentHelper::actingAs(['view_any_inventory_receipt', 'view_inventory_receipt']);

    Livewire::test(ViewReceipt::class, ['record' => $receipt->id])
        ->assertOk()
        ->assertActionHidden(OperationActions\ValidateAction::class)
        ->assertActionHidden(OperationActions\CancelAction::class);
});

it('offers validate and cancel to a user who may update the receipt', function () {
    $receipt = readyReceipt();

    FilamentHelper::actingAs(['view_any_inventory_receipt', 'view_inventory_receipt', 'update_inventory_receipt']);

    Livewire::test(ViewReceipt::class, ['record' => $receipt->id])
        ->assertOk()
        ->assertActionVisible(OperationActions\ValidateAction::class)
        ->assertActionVisible(OperationActions\CancelAction::class);
});

it('answers the rule for a plain operation through its type, and refuses no user', function () {
    $receipt = readyReceipt();
    $plain = Operation::withoutGlobalScopes()->find($receipt->id);

    $viewer = FilamentHelper::actingAs(['view_inventory_receipt']);

    expect($plain->mayBeProcessedBy($viewer))->toBeFalse()
        ->and($plain->mayBeProcessedBy(null))->toBeFalse();

    $editor = FilamentHelper::actingAs(['view_inventory_receipt', 'update_inventory_receipt']);

    expect($plain->mayBeProcessedBy($editor))->toBeTrue();
});

it('refuses to validate from the barcode screen without the update right', function () {
    $receipt = readyReceipt();
    $plain = Operation::withoutGlobalScopes()->find($receipt->id);

    FilamentHelper::actingAs(['view_any_inventory_receipt', 'view_inventory_receipt']);

    Livewire::test(BarcodeOperation::class, ['operationType' => $plain->operationType, 'operation' => $plain])
        ->call('executeAction', 'validate')
        ->assertSet('notice', __('barcode::app.actions.not-allowed'));

    expect($receipt->refresh()->state)->not->toBe(OperationState::DONE);
});
