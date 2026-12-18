<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Operations\Actions\ValidateAction;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource\Pages\ViewDelivery;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Services\TransferValidator;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * UF-044i (upstream #1788; owner decision 2026-12-17: "warn, still allow"):
 * validating a delivery for more than is on hand left negative stock without
 * a word. Validate now warns, naming the product and what is on hand, and
 * still lets the person go ahead: stock valuation handles negative stock on
 * purpose. If a later change turns the warning into a refusal, this file
 * must be inverted with the owner's agreement, not weakened.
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

    InventoryHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product(['name' => 'Medjool Dates 250g']);
    $this->stock = $this->warehouse->lotStockLocation;
});

function overShippedDelivery($warehouse, $product, float $onHand, float $shipped): Operation
{
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, $onHand);

    $delivery = InventoryHelper::delivery($warehouse, [[$product, $shipped]]);

    Inventory::confirmTransfer($delivery);
    InventoryHelper::pick($delivery->refresh()->moves->first(), $shipped);

    return $delivery->refresh();
}

it('lists the product and what is on hand when a delivery ships more than the stock', function () {
    $delivery = overShippedDelivery($this->warehouse, $this->product, 45, 60);

    $shortfalls = app(TransferValidator::class)->shortfalls($delivery);

    expect($shortfalls)->toHaveCount(1)
        ->and($shortfalls->first()['product'])->toBe('Medjool Dates 250g')
        ->and($shortfalls->first()['on_hand'])->toBe(45.0)
        ->and($shortfalls->first()['quantity'])->toBe(60.0);
});

it('lists nothing when the delivery ships what is on hand', function () {
    $delivery = overShippedDelivery($this->warehouse, $this->product, 45, 45);

    expect(app(TransferValidator::class)->shortfalls($delivery))->toBeEmpty();
});

it('warns before validating more than is on hand, and still validates', function () {
    $delivery = overShippedDelivery($this->warehouse, $this->product, 45, 60);

    FilamentHelper::actingAs(['view_any_inventory_delivery', 'view_inventory_delivery', 'update_inventory_delivery']);

    Livewire::test(ViewDelivery::class, ['record' => $delivery->id])
        ->mountAction(ValidateAction::class)
        ->assertActionMounted(ValidateAction::class)
        ->assertMountedActionModalSee('Medjool Dates 250g')
        ->assertMountedActionModalSee('only 45')
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($delivery->refresh()->state)->toBe(OperationState::DONE)
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(-15.0);
});

it('validates at once when there is enough stock', function () {
    $delivery = overShippedDelivery($this->warehouse, $this->product, 45, 45);

    FilamentHelper::actingAs(['view_any_inventory_delivery', 'view_inventory_delivery', 'update_inventory_delivery']);

    Livewire::test(ViewDelivery::class, ['record' => $delivery->id])
        ->callAction(ValidateAction::class);

    expect($delivery->refresh()->state)->toBe(OperationState::DONE)
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(0.0);
});
