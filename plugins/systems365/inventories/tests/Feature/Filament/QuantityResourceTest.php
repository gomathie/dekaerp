<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource\Pages\ManageQuantities;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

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

    InventoryHelper::enableLocations();

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product();
    $this->stock = $this->warehouse->lotStockLocation;
});

it('forbids listing inventory quantities without permission', function () {
    FilamentHelper::actingAs([]);

    Livewire::test(ManageQuantities::class)->assertForbidden();
});

it('lists inventory quantities for authorized users', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity']);

    Livewire::test(ManageQuantities::class)->assertOk();
});

it('lists a quant with its adjustment columns for authorized users', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity']);

    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);

    Livewire::test(ManageQuantities::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$quant])
        ->assertCanRenderTableColumn('product.name')
        ->assertCanRenderTableColumn('location.full_name')
        ->assertCanRenderTableColumn('quantity')
        ->assertCanRenderTableColumn('counted_quantity');
});

it('finds a quant by searching its product name', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity']);

    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);

    Livewire::test(ManageQuantities::class)
        ->searchTable($this->product->name)
        ->assertCanSeeTableRecords([$quant]);
});

it('shows the on hand quantity of a stocked up quant', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity']);

    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);

    Livewire::test(ManageQuantities::class)
        ->assertOk()
        ->assertTableColumnStateSet('quantity', 10, record: $quant);
});

it('exposes the inventory adjustment preset views', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity']);

    $views = Livewire::test(ManageQuantities::class)
        ->assertOk()
        ->instance()
        ->getPresetTableViews();

    expect(array_keys($views))->toBe([
        'internal_locations',
        'transit_locations',
        'on_hand',
        'to_count',
        'to_apply',
    ]);
});

it('lists a quant to a user of the owning company', function () {
    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);

    FilamentHelper::actingAsCompanyUser(InventoryHelper::company(), ['view_any_inventory_quantity']);

    Livewire::test(ManageQuantities::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$quant]);
});

it('hides a quant owned by another company from the list', function () {
    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);

    FilamentHelper::actingAsCompanyUser(CompanyHelper::company(), ['view_any_inventory_quantity']);

    Livewire::test(ManageQuantities::class)
        ->assertOk()
        ->assertCanNotSeeTableRecords([$quant]);
});

/**
 * TRACE365, 2026-11-22: applying one count deleted every other pending count,
 * because purgeEmpty() removed zero-quantity rows still holding a count.
 */
it('keeps other pending counts when one count is applied', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity', 'create_inventory_quantity', 'update_inventory_quantity']);

    $other = InventoryHelper::product();

    $pending = fn ($product, float $counted) => ProductQuantity::query()->create([
        'product_id'             => $product->id,
        'location_id'            => $this->stock->id,
        'quantity'               => 0,
        'counted_quantity'       => $counted,
        'inventory_quantity_set' => true,
        'company_id'             => $this->stock->company_id,
    ]);

    $first = $pending($this->product, 7);
    $second = $pending($other, 3);

    Livewire::test(ManageQuantities::class)->callTableAction('apply', $first);

    expect((float) $first->fresh()->quantity)->toBe(7.0)
        ->and($second->fresh())->not->toBeNull()
        ->and((bool) $second->fresh()->inventory_quantity_set)->toBeTrue()
        ->and((float) $second->fresh()->counted_quantity)->toBe(3.0);
});

/**
 * Add Quantity, one request per step. Not `callTableAction()`: Livewire leaves
 * the component the test holds in its dehydrated form, so the helper finds no
 * mounted action and returns without submitting (2026-12-19; the same fault as
 * accounts `InvoiceEmailMessageTest`). A browser starts from the snapshot.
 *
 * @param  array<string, mixed>  $data
 */
function addQuantity(array $data): Testable
{
    return Livewire::test(ManageQuantities::class)
        ->mountTableAction('create')
        ->setTableActionData($data)
        ->callMountedTableAction();
}

/**
 * U58 (2026-12-01): Add Quantity applies the count at once by default, through
 * the same rule as the list's Apply (ProductQuantity::applyCount), so the
 * inventory adjustment move is recorded. Off keeps the two-step count.
 */
it('applies a new quantity at once and records the adjustment move', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity', 'create_inventory_quantity', 'update_inventory_quantity']);

    addQuantity([
        'location_id'      => $this->stock->id,
        'product_id'       => $this->product->id,
        'counted_quantity' => 12,
    ])->assertHasNoTableActionErrors();

    $quant = ProductQuantity::query()
        ->where('product_id', $this->product->id)
        ->where('location_id', $this->stock->id)
        ->firstOrFail();

    expect((float) $quant->quantity)->toBe(12.0)
        ->and((bool) $quant->inventory_quantity_set)->toBeFalse()
        ->and(Move::query()
            ->where('product_id', $this->product->id)
            ->where('source_location_id', InventoryHelper::inventoryAdjustmentLocation()->id)
            ->where('destination_location_id', $this->stock->id)
            ->exists())->toBeTrue();
});

it('keeps a new quantity as a pending count when apply now is off', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity', 'create_inventory_quantity', 'update_inventory_quantity']);

    addQuantity([
        'location_id'      => $this->stock->id,
        'product_id'       => $this->product->id,
        'counted_quantity' => 5,
        'apply_now'        => false,
    ])->assertHasNoTableActionErrors();

    $quant = ProductQuantity::query()
        ->where('product_id', $this->product->id)
        ->where('location_id', $this->stock->id)
        ->firstOrFail();

    expect((float) $quant->quantity)->toBe(0.0)
        ->and((bool) $quant->inventory_quantity_set)->toBeTrue()
        ->and((float) $quant->counted_quantity)->toBe(5.0);
});

/**
 * UF-041 (upstream #1741, #1743), 2026-12-19: goods can leave between typing
 * a count and applying it. The adjustment is worked out when applied, and the
 * adjustment location moves by it instead of being overwritten with minus the
 * product's whole stock.
 */
it('books the difference found when the count is applied, not when it was typed', function () {
    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);
    $adjustment = InventoryHelper::inventoryAdjustmentLocation();

    $adjusted = fn (): float => (float) ProductQuantity::query()
        ->where('product_id', $this->product->id)
        ->where('location_id', $adjustment->id)
        ->sum('quantity');

    $before = $adjusted();

    $quant->update(['counted_quantity' => 8, 'inventory_quantity_set' => true, 'inventory_diff_quantity' => -2]);

    // One is sold before the count is applied.
    ProductQuantity::applyQuantityDelta($this->product, $this->stock, -1);

    $quant->applyCount();

    expect((float) $quant->fresh()->quantity)->toBe(8.0)
        ->and((float) Move::query()
            ->where('product_id', $this->product->id)
            ->where('is_inventory', true)
            ->where('source_location_id', $this->stock->id)
            ->where('destination_location_id', $adjustment->id)
            ->sum('quantity'))->toBe(1.0)
        ->and($adjusted() - $before)->toBe(1.0);
});

it('books nothing when stock already matches the count', function () {
    $quant = InventoryHelper::stockUp($this->product, $this->stock, 10);
    $moves = fn (): int => Move::query()->where('product_id', $this->product->id)->where('is_inventory', true)->count();

    $quant->update(['counted_quantity' => 9, 'inventory_quantity_set' => true, 'inventory_diff_quantity' => -1]);
    ProductQuantity::applyQuantityDelta($this->product, $this->stock, -1);

    $before = $moves();
    $quant->applyCount();

    expect((float) $quant->fresh()->quantity)->toBe(9.0)
        ->and((bool) $quant->fresh()->inventory_quantity_set)->toBeFalse()
        ->and($moves())->toBe($before);
});

it('offers active products but not archived variants in the Add quantity product picker', function () {
    FilamentHelper::actingAs(['view_any_inventory_quantity', 'create_inventory_quantity', 'update_inventory_quantity']);

    $active = InventoryHelper::product(['name' => 'Active variant UF045F']);
    $archived = InventoryHelper::product(['name' => 'Archived variant UF045F']);
    $archived->delete();

    Livewire::test(ManageQuantities::class)
        ->mountTableAction('create')
        ->assertSchemaComponentExists('product_id', checkComponentUsing: function ($select) use ($active, $archived): bool {
            $offered = $select->getOptions();

            return array_key_exists($active->id, $offered) && ! array_key_exists($archived->id, $offered);
        });
});
