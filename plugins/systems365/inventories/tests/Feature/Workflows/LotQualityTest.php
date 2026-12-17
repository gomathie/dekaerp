<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\LotQualityDecision;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Services\LotQuality;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Lot quality state and the dispatch gate (plan 13 WF-2).
 *
 * Existing lots stay `none` and behave as today. A held or rejected lot is
 * skipped by reservation even when named, and cannot leave internal stock.
 * A rejected lot may only leave as scrap. The service repeats the release
 * permission, the Inventory grant and company membership because
 * Gate::before skips policies.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
});

function qualityLotProduct(): \Systems365\Inventory\Models\Product
{
    return InventoryHelper::lotTrackedProduct();
}

it('leaves a new lot in quality state none so existing stock is unchanged', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-NONE');

    expect($lot->quality_state)->toBe(LotQualityState::NONE);
});

it('does not let a payload set quality_state on the lot', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-FILL');

    $lot->fill(['quality_state' => LotQualityState::RELEASED->value])->save();

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::NONE);
});

it('refuses to hold a lot when the user cannot release lots', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-NOPERM');

    FilamentHelper::actingAs(['view_any_inventory_lot', 'view_inventory_lot', 'update_inventory_lot']);

    expect(fn () => app(LotQuality::class)->hold($lot, 'qc'))
        ->toThrow(ValidationException::class, __('inventories::lot-quality.errors.not-allowed'));

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::NONE);
});

it('holds a lot and records who decided', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-HOLD');

    FilamentHelper::actingAs(['release_inventory_lot']);

    $held = app(LotQuality::class)->hold($lot, 'waiting for QC');

    expect($held->quality_state)->toBe(LotQualityState::HELD)
        ->and(LotQualityDecision::query()->where('lot_id', $lot->id)->count())->toBe(1)
        ->and(LotQualityDecision::query()->where('lot_id', $lot->id)->first()->reason)->toBe('waiting for QC');
});

it('refuses a quality decision on another company lot', function () {
    $other = CompanyHelper::company();
    $product = InventoryHelper::lotTrackedProduct(['company_id' => $other->id]);
    $lot = Lot::withoutGlobalScopes()->create([
        'name'       => 'LOT-OTHER',
        'product_id' => $product->id,
        'uom_id'     => $product->uom_id,
        'company_id' => $other->id,
    ]);

    FilamentHelper::actingAsCompanyUser(InventoryHelper::company(), ['release_inventory_lot']);

    expect(fn () => app(LotQuality::class)->hold($lot, 'qc'))
        ->toThrow(ValidationException::class);
});

it('skips a held lot even when the lot is named', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    InventoryHelper::trackLots($warehouse->outType);
    $lot = InventoryHelper::lot($product, 'LOT-NAMED');
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 10, $lot->id);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    $plan = ProductQuantity::planReservation(
        $product,
        $warehouse->lotStockLocation,
        10,
        lot: $lot->refresh(),
    );

    expect($plan)->toBe([]);
});

it('refuses to complete a delivery of a held lot and writes no done move', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    InventoryHelper::trackLots($warehouse->outType);
    $lot = InventoryHelper::lot($product, 'LOT-SHIP');
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 10, $lot->id);

    $operation = InventoryHelper::delivery($warehouse, [[$product, 4]]);
    Inventory::confirmTransfer($operation);
    $move = $operation->refresh()->moves->first();
    $move->lines->first()?->update(['lot_id' => $lot->id, 'lot_name' => $lot->name, 'is_picked' => true, 'qty' => 4]);
    $move->update(['quantity' => 4, 'is_picked' => true]);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    expect(fn () => Inventory::completeTransfer($operation->refresh()))
        ->toThrow(ValidationException::class);

    expect($operation->refresh()->state)->not->toBe(OperationState::DONE)
        ->and($move->refresh()->state)->not->toBe(MoveState::DONE)
        ->and((float) ProductQuantity::withoutGlobalScopes()->where('lot_id', $lot->id)->sum('quantity'))->toBe(10.0);
});

it('lets a released lot leave on a delivery', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    InventoryHelper::trackLots($warehouse->outType);
    $lot = InventoryHelper::lot($product, 'LOT-OK');
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 10, $lot->id);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');
    app(LotQuality::class)->release($lot->refresh(), 'passed');

    $operation = InventoryHelper::delivery($warehouse, [[$product, 4]]);
    Inventory::confirmTransfer($operation);
    $move = $operation->refresh()->moves->first();

    if ($move->lines->isEmpty()) {
        Inventory::reserveTransfer($operation->refresh());
        $move = $operation->refresh()->moves->first();
    }

    $move->lines->first()->update(['lot_id' => $lot->id, 'lot_name' => $lot->name, 'is_picked' => true]);
    $move->update(['is_picked' => true]);

    Inventory::completeTransfer($operation->refresh());

    expect($operation->refresh()->state)->toBe(OperationState::DONE)
        ->and((float) ProductQuantity::withoutGlobalScopes()->where('lot_id', $lot->id)->where('location_id', $warehouse->lotStockLocation->id)->sum('quantity'))->toBe(6.0);
});

it('refuses to scrap a held lot', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-SCRAP-HOLD');
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 5, $lot->id);
    $scrapLocation = InventoryHelper::scrapLocation();

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    $scrap = InventoryHelper::scrap($product, $warehouse->lotStockLocation, $scrapLocation, 2, $lot->id);

    expect(fn () => $scrap->validate())->toThrow(ValidationException::class);
    expect($scrap->refresh()->state)->toBe(ScrapState::DRAFT)
        ->and((float) ProductQuantity::withoutGlobalScopes()->where('lot_id', $lot->id)->where('location_id', $warehouse->lotStockLocation->id)->sum('quantity'))->toBe(5.0);
});

it('allows a count write-off of a rejected lot', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-COUNT-REJ');
    $quant = InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 8, $lot->id);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->reject($lot, 'failed seal test');

    InventoryHelper::applyInventoryAdjustment($quant->refresh(), 3);

    expect((float) $quant->refresh()->quantity)->toBe(3.0);
});

it('allows scrap of a rejected lot', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-SCRAP-REJ');
    InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 5, $lot->id);
    $scrapLocation = InventoryHelper::scrapLocation();

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->reject($lot, 'failed seal test');

    $scrap = InventoryHelper::scrap($product, $warehouse->lotStockLocation, $scrapLocation, 2, $lot->id);

    expect($scrap->validate())->toBeTrue()
        ->and($scrap->refresh()->state)->toBe(ScrapState::DONE);
});

it('refuses a stock count that would write a held lot off', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-COUNT');
    $quant = InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 8, $lot->id);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    expect(fn () => InventoryHelper::applyInventoryAdjustment($quant->refresh(), 3))
        ->toThrow(ValidationException::class);

    expect((float) $quant->refresh()->quantity)->toBe(8.0);
});

it('refuses applyCount on a held lot before the quantity is written', function () {
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-APPLY');
    $quant = InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 8, $lot->id);
    $quant->update([
        'counted_quantity'        => 3,
        'inventory_diff_quantity' => -5,
        'inventory_quantity_set'  => true,
    ]);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    expect(fn () => $quant->refresh()->applyCount())->toThrow(ValidationException::class);
    expect((float) $quant->refresh()->quantity)->toBe(8.0);
});

it('starts a manufactured lot held when the product requires release', function () {
    $product = qualityLotProduct();
    $product->forceFill(['requires_release' => true])->save();
    $lot = InventoryHelper::lot($product, 'LOT-MO');

    app(LotQuality::class)->holdManufacturedLot($lot->refresh());

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::HELD);
});

it('does not hold a manufactured lot when the product does not require release', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-FREE');

    app(LotQuality::class)->holdManufacturedLot($lot);

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::NONE);
});

it('never updates or deletes a quality decision', function () {
    $lot = InventoryHelper::lot(qualityLotProduct(), 'LOT-IMM');

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    $decision = LotQualityDecision::query()->where('lot_id', $lot->id)->firstOrFail();

    expect(fn () => $decision->update(['reason' => 'changed']))->toThrow(RuntimeException::class)
        ->and(fn () => $decision->delete())->toThrow(RuntimeException::class);
});

it('generates the release_inventory_lot permission Shield screens ask for', function () {
    FilamentHelper::bootAdminPanel();

    $resources = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($resources)->toContain('release_inventory_lot');
});

it('refuses to release a rejected lot', function () {
    // Review 2026-12-16: releasing a rejected lot made its remainder sellable.
    $product = qualityLotProduct();
    $lot = InventoryHelper::lot($product, 'LOT-REJ-FINAL');

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->reject($lot, 'failed seal test');

    expect(fn () => app(LotQuality::class)->release($lot->refresh(), 'retest'))
        ->toThrow(ValidationException::class, __('inventories::lot-quality.errors.rejected-final'));

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::REJECTED);
});

it('checks a held lot on a direct quantity edit but leaves stock moves to move completion', function () {
    // Review 2026-12-16: the saving hook refused every decrease, so a shift
    // reverse to Production (A-WF-11) could not move the held lot.
    // MoveCompleter checks moves with their destination; the hook guards
    // only direct edits.
    $product = qualityLotProduct();
    $warehouse = InventoryHelper::warehouse();
    $lot = InventoryHelper::lot($product, 'LOT-HELD-MOVE');
    $quant = InventoryHelper::stockUp($product, $warehouse->lotStockLocation, 8, $lot->id);

    FilamentHelper::actingAs(['release_inventory_lot']);
    app(LotQuality::class)->hold($lot, 'qc');

    expect(fn () => InventoryHelper::editProductQuantity($quant->refresh(), 5))
        ->toThrow(ValidationException::class);

    ProductQuantity::applyQuantityDelta($product, $warehouse->lotStockLocation, -2, $lot->refresh());

    expect((float) $quant->refresh()->quantity)->toBe(6.0);
});
