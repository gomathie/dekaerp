<?php

use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource;
use Systems365\Purchase\Models\ProductSupplier;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * UF-050b (upstream #1908, PR #1987): changing a purchase order line's
 * quantity replaced the price agreed with the vendor by the price list or the
 * product cost, even on a line already billed.
 */
beforeEach(function () {
    foreach (['inventories', 'purchases'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    PurchaseHelper::actingAsAdmin();

    $this->partner = PurchaseHelper::partner();
    $this->product = PurchaseHelper::product(['cost' => 0.80, 'price' => 1.00]);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function repricesOnQuantityChange(array $overrides): bool
{
    $state = array_merge([
        'product_id'        => test()->product->id,
        'product_qty'       => 10,
        'uom_id'            => test()->product->uom_id,
        'price_unit'        => 0.80,
        'qty_invoiced'      => 0,
        '../../partner_id'  => test()->partner->id,
        '../../currency_id' => PurchaseHelper::currency()->id,
        '../../company_id'  => PurchaseHelper::company()->id,
    ], $overrides);

    $get = Mockery::mock(Get::class);
    $get->shouldReceive('__invoke')->andReturnUsing(fn (string $path = '', bool $isAbsolute = false): mixed => $state[$path] ?? null);

    $method = new ReflectionMethod(OrderResource::class, 'repricesOnQuantityChange');

    return $method->invoke(null, $get);
}

it('keeps a hand-typed unit price when the quantity changes and the vendor has no price list entry', function () {
    expect(repricesOnQuantityChange(['price_unit' => 0.65]))->toBeFalse()
        ->and(repricesOnQuantityChange(['price_unit' => 0.80]))->toBeTrue();
});

it('never reprices a purchase order line that is already billed', function () {
    expect(repricesOnQuantityChange(['price_unit' => 0.80, 'qty_invoiced' => 2]))->toBeFalse();
});

it('still applies a vendor quantity break when the quantity changes', function () {
    ProductSupplier::query()->create([
        'product_id'  => $this->product->id,
        'partner_id'  => $this->partner->id,
        'min_qty'     => 5,
        'price'       => 0.70,
        'currency_id' => PurchaseHelper::currency()->id,
        'company_id'  => $this->product->company_id,
    ]);

    expect(repricesOnQuantityChange(['price_unit' => 0.65]))->toBeTrue();
});
