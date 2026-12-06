<?php

use Illuminate\Routing\RouteCollection;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\Inventory\Filament\Widgets\InventoryHeadlineWidget;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Product as InventoryProduct;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Product\Enums\ProductRemoval;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Lot and expiry dates (I7, user 2026-12-02): a lot of a product with expiry
 * dates gets its dates from the product's days; products with expiry dates
 * always go out earliest-expiry first; automatic reservation skips lots past
 * their removal date (a named lot can still be taken); expiring and expired
 * lots with stock on hand appear in Needs attention.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
});

function expiringProduct(): InventoryProduct
{
    $product = InventoryHelper::product([
        'tracking'            => ProductTracking::LOT,
        'use_expiration_date' => true,
        'expiration_time'     => 30,
        'use_time'            => 10,
        'removal_time'        => 5,
        'alert_time'          => 7,
    ]);

    return InventoryProduct::withoutGlobalScopes()->findOrFail($product->id);
}

function expiryLot(InventoryProduct $product, string $name, ?string $expires = null): Lot
{
    return Lot::query()->create(array_filter([
        'name'            => $name,
        'product_id'      => $product->id,
        'company_id'      => $product->company_id ?? InventoryHelper::company()->id,
        'expiration_date' => $expires,
    ]));
}

it('works out a new lot dates from the product days', function () {
    $product = expiringProduct();

    $lot = expiryLot($product, 'LOT-A');

    expect($lot->expiration_date->toDateString())->toBe(now()->addDays(30)->toDateString())
        ->and($lot->use_date->toDateString())->toBe(now()->addDays(20)->toDateString())
        ->and($lot->removal_date->toDateString())->toBe(now()->addDays(25)->toDateString())
        ->and($lot->alert_date->toDateString())->toBe(now()->addDays(23)->toDateString());
});

it('moves the other dates when the expiration date is changed', function () {
    $product = expiringProduct();
    $lot = expiryLot($product, 'LOT-B');

    $lot->update(['expiration_date' => now()->addDays(60)]);

    expect($lot->refresh()->removal_date->toDateString())->toBe(now()->addDays(55)->toDateString())
        ->and($lot->alert_date->toDateString())->toBe(now()->addDays(53)->toDateString());
});

it('always picks a product with expiry dates earliest expiry first', function () {
    $product = expiringProduct();
    $warehouse = InventoryHelper::warehouse();
    $stock = $warehouse->lotStockLocation;

    // Received first but expiring later: first in first out would take it.
    $later = expiryLot($product, 'LATER', now()->addDays(90)->toDateTimeString());
    $sooner = expiryLot($product, 'SOONER', now()->addDays(40)->toDateTimeString());
    InventoryHelper::stockUp($product, $stock, 5, $later->id)->forceFill(['incoming_at' => now()->subDays(10)])->saveQuietly();
    InventoryHelper::stockUp($product, $stock, 5, $sooner->id)->forceFill(['incoming_at' => now()])->saveQuietly();

    $plan = ProductQuantity::planReservation($product, $stock, 3);

    expect(ProductQuantity::resolveRemovalStrategy($product, $stock))->toBe(ProductRemoval::FEFO->value)
        ->and($plan[0]->stock->lot_id)->toBe($sooner->id);
});

it('skips a lot past its removal date when reserving, unless that lot is asked for', function () {
    $product = expiringProduct();
    $stock = InventoryHelper::warehouse()->lotStockLocation;

    $expired = expiryLot($product, 'OLD', now()->subDay()->toDateTimeString());
    $fresh = expiryLot($product, 'NEW', now()->addDays(60)->toDateTimeString());
    InventoryHelper::stockUp($product, $stock, 5, $expired->id);
    InventoryHelper::stockUp($product, $stock, 5, $fresh->id);

    $plan = ProductQuantity::planReservation($product, $stock, 8);
    $reservedLots = collect($plan)->map(fn ($planned) => $planned->stock->lot_id)->unique()->values()->all();

    expect($reservedLots)->toBe([$fresh->id])
        ->and(collect($plan)->sum(fn ($planned) => $planned->quantity))->toBe(5.0);

    // Named on purpose (to scrap it or return it): it can still be taken.
    $named = ProductQuantity::planReservation($product, $stock, 2, lot: $expired);

    expect($named[0]->stock->lot_id)->toBe($expired->id);
});

it('lists lots with stock that are expiring or expired in needs attention', function () {
    $product = expiringProduct();
    $stock = InventoryHelper::warehouse()->lotStockLocation;

    // Expires in 6 days: past its alert date (7 days before), not yet past
    // removal (5 days before).
    $expiring = expiryLot($product, 'SOON', now()->addDays(6)->toDateTimeString());
    $expired = expiryLot($product, 'GONE', now()->subDay()->toDateTimeString());
    expiryLot($product, 'EMPTY', now()->subDay()->toDateTimeString());
    InventoryHelper::stockUp($product, $stock, 4, $expiring->id);
    InventoryHelper::stockUp($product, $stock, 2, $expired->id);

    expect(Lot::query()->expiringSoon()->pluck('id')->all())->toContain($expiring->id)
        ->and(Lot::query()->expired()->pluck('id')->all())->toContain($expired->id);

    $items = collect(InventoryHeadlineWidget::attention())->keyBy(fn (array $item) => $item['tone'].':'.$item['label']);
    $counts = collect(InventoryHeadlineWidget::attention())->pluck('count', 'label');

    // The lot without stock is not counted.
    expect($counts[trans_choice('inventories::filament/widgets/inventory-headline.lots-expiring', 1, ['count' => 1])] ?? null)->toBe(1)
        ->and($counts[trans_choice('inventories::filament/widgets/inventory-headline.lots-expired', 1, ['count' => 1])] ?? null)->toBe(1)
        ->and($items)->not->toBeEmpty();
});

/**
 * v1.18.32 (Sentry DEKAERP-2J/2K): with lots switched off when the route
 * cache was built, the Lots list has no route, and building the expiry link
 * answered 500 on every dashboard. The items must build without it.
 */
it('leaves the expiry items out when the lots list has no route', function () {
    $base = LotResource::getRouteBaseName();
    $routes = new RouteCollection;

    foreach (app('router')->getRoutes() as $route) {
        if (! str_starts_with((string) $route->getName(), $base)) {
            $routes->add($route);
        }
    }

    app('router')->setRoutes($routes);

    // Before the fix this call threw "Route [...lots.index] not defined".
    $labels = collect(InventoryHeadlineWidget::attention())->pluck('label')->all();

    expect($labels)->not->toContain(trans_choice('inventories::filament/widgets/inventory-headline.lots-expired', 0, ['count' => 0]))
        ->and($labels)->not->toContain(trans_choice('inventories::filament/widgets/inventory-headline.lots-expiring', 0, ['count' => 0]));
});
