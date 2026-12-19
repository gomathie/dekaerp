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

/**
 * UF-044h follow-up: one reservation locked the quants product by product in
 * the order its moves arrived, so two deliveries listing A, B and B, A could
 * deadlock. Every reservation now locks in product id order.
 */
it('locks the products of one reservation in product id order, whatever order the moves arrive in', function () {
    $second = InventoryHelper::product();

    [$low, $high] = $this->product->id < $second->id ? [$this->product, $second] : [$second, $this->product];

    InventoryHelper::stockUp($low, $this->stock, 10);
    InventoryHelper::stockUp($high, $this->stock, 10);

    $delivery = InventoryHelper::delivery($this->warehouse, [[$high, 2], [$low, 2]]);

    expect($delivery->moves()->orderBy('id')->pluck('product_id')->all())->toBe([$high->id, $low->id]);

    $lockedProducts = [];

    DB::listen(function (QueryExecuted $query) use (&$lockedProducts): void {
        $sql = $query->toRawSql();

        if (str_contains($sql, 'inventories_product_quantities')
            && str_contains(strtolower($sql), 'for update')
            && preg_match('/"product_id" = (\d+)/', $sql, $match)) {
            $lockedProducts[] = (int) $match[1];
        }
    });

    Inventory::confirmTransfer($delivery);

    expect(array_values(array_unique($lockedProducts)))->toBe([$low->id, $high->id])
        ->and(InventoryHelper::reserved($low, $this->stock))->toBe(2.0)
        ->and(InventoryHelper::reserved($high, $this->stock))->toBe(2.0);
});
