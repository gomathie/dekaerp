<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Facades\Inventory;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * UF-044h (upstream #1785): two people reserving the last units at once could
 * both get them, because planReservation() read the free quantity without a
 * lock. The quants are now locked before they are read, inside the
 * transaction MoveReserver opens. Two real concurrent connections cannot be
 * run in one test, so this pins that the lock is taken inside a transaction
 * and that reservations one after the other never hand out more than is on
 * hand.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    InventoryHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product();
    $this->stock = $this->warehouse->lotStockLocation;
});

it('locks the stock rows inside a transaction before planning a reservation', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $delivery = InventoryHelper::delivery($this->warehouse, [[$this->product, 4]]);

    $locks = [];

    // The test itself runs inside a transaction (DatabaseTransactions), so
    // the lock must sit deeper than this level: in MoveReserver's own.
    $testLevel = DB::transactionLevel();

    DB::listen(function (QueryExecuted $query) use (&$locks): void {
        if (str_contains($query->sql, 'inventories_product_quantities') && str_contains(strtolower($query->sql), 'for update')) {
            $locks[] = DB::transactionLevel();
        }
    });

    Inventory::confirmTransfer($delivery);

    expect($locks)->not->toBeEmpty()
        ->and(min($locks))->toBeGreaterThan($testLevel);
});

it('never reserves more than is on hand when two deliveries ask for the last units', function () {
    InventoryHelper::stockUp($this->product, $this->stock, 10);

    $first = InventoryHelper::delivery($this->warehouse, [[$this->product, 8]]);
    $second = InventoryHelper::delivery($this->warehouse, [[$this->product, 8]]);

    Inventory::confirmTransfer($first);
    Inventory::confirmTransfer($second);

    expect(InventoryHelper::reserved($this->product, $this->stock))->toBe(10.0)
        ->and($first->refresh()->moves->first()->state)->toBe(MoveState::ASSIGNED)
        ->and($second->refresh()->moves->first()->state)->toBe(MoveState::PARTIALLY_ASSIGNED)
        ->and((float) $second->moves->first()->quantity)->toBe(2.0);
});
