<?php

use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Scrap;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    InventoryHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product();
    $this->stock = $this->warehouse->lotStockLocation;
    $this->scrapLocation = InventoryHelper::scrapLocation();
});

it('moves the scrapped quantity out of stock into the scrap location on validate', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 3);

    $scrap->validate();

    expect($scrap->refresh()->state)->toBe(ScrapState::DONE)
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(7.0)
        ->and(InventoryHelper::onHand($this->product, $this->scrapLocation))->toBe(3.0);
});

it('scraps all of the stock, leaving none behind', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 10);

    expect($scrap->validate())->toBeTrue()
        ->and($scrap->refresh()->state)->toBe(ScrapState::DONE)
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(0.0)
        ->and(InventoryHelper::onHand($this->product, $this->scrapLocation))->toBe(10.0);
});

it('refuses to validate a scrap when the source has insufficient quantity', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 2);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 5);

    expect($scrap->validate())->toBeFalse()
        ->and($scrap->refresh()->state)->toBe(ScrapState::DRAFT)
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(2.0);
});

it('records an inventory move for the scrap', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 3);

    $scrap->validate();

    expect(Move::query()->where('scrap_id', $scrap->id)->exists())->toBeTrue();
});

/**
 * UF-044g (upstream #1787, PR #1852): scrapping stock a delivery had reserved
 * left the delivery "ready" for goods that were gone. The reservation the
 * scrap no longer leaves room for is released, so on hand and reserved agree.
 */
it('scraps reserved stock and releases the reservation it no longer covers', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 36);

    $delivery = InventoryHelper::delivery($this->warehouse, [[$this->product, 30]]);

    Inventory::confirmTransfer($delivery);

    expect(InventoryHelper::reserved($this->product, $this->stock))->toBe(30.0);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 12);

    expect($scrap->validate())->toBeTrue()
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(24.0)
        ->and(InventoryHelper::reserved($this->product, $this->stock))->toBe(24.0)
        ->and($delivery->refresh()->moves->first()->state)->toBe(MoveState::PARTIALLY_ASSIGNED)
        ->and($delivery->moves->first()->quantity)->toEqual(24.0);
});

it('leaves a reservation alone when the scrap takes only free stock', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 36);

    $delivery = InventoryHelper::delivery($this->warehouse, [[$this->product, 20]]);

    Inventory::confirmTransfer($delivery);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 10);

    expect($scrap->validate())->toBeTrue()
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(26.0)
        ->and(InventoryHelper::reserved($this->product, $this->stock))->toBe(20.0)
        ->and($delivery->refresh()->moves->first()->state)->toBe(MoveState::ASSIGNED);
});

/**
 * UF-044g follow-up: what is reserved beyond what is left is compared at the
 * unit's rounding, so a leftover smaller than the unit can count does not
 * release a delivery's reservation and send it back to partially available.
 */
it('leaves a reservation alone when the scrap goes past it only by rounding noise', function () {
    $this->product->uom->update(['rounding' => 0.01]);

    InventoryHelper::stockUp($this->product, $this->stock, 36);

    $delivery = InventoryHelper::delivery($this->warehouse, [[$this->product, 30]]);

    Inventory::confirmTransfer($delivery);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 6.0001);

    expect($scrap->validate())->toBeTrue()
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(29.9999)
        ->and(InventoryHelper::reserved($this->product, $this->stock))->toBe(30.0)
        ->and($delivery->refresh()->moves->first()->state)->toBe(MoveState::ASSIGNED);
});

it('does not take the stock twice when the same scrap is validated again', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $scrap = InventoryHelper::scrap($this->product, $this->stock, $this->scrapLocation, 3);

    $stale = Scrap::query()->findOrFail($scrap->id);

    $scrap->validate();

    expect($stale->validate())->toBeTrue()
        ->and(InventoryHelper::onHand($this->product, $this->stock))->toBe(7.0)
        ->and(Move::query()->where('scrap_id', $scrap->id)->count())->toBe(1);
});
