<?php

use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages\ListStockCounts;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages\ViewStockCount;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\RelationManagers\LinesRelationManager;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\StockCount;
use Systems365\Inventory\Models\StockCountLine;
use Systems365\Inventory\Services\StockCounts;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Stock counts (I5, user decisions 2026-12-02): a numbered count lists the
 * stock of a location and its sub-locations; counted quantities are applied
 * all at once, as stock adjustments, only by someone with "Apply stock
 * count"; ABC classes from 12 months of deliveries drive cycle counts.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    InventoryHelper::actingAsAdmin();

    Move::forgetAdditionalFlag();

    $this->company = InventoryHelper::company();
    $this->warehouse = InventoryHelper::warehouse();
    $this->stock = $this->warehouse->lotStockLocation;
    $this->counts = app(StockCounts::class);
});

afterEach(fn () => Move::forgetAdditionalFlag());

function countOf(float $quantity, ?Product $product = null): array
{
    $product ??= InventoryHelper::product(['cost' => 5]);
    InventoryHelper::stockUp($product, test()->stock, $quantity);

    $count = test()->counts->create(test()->company->id, test()->stock->id);

    return [$count, $product];
}

function onHandIn(Product $product, Location $location): float
{
    return (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $product->id)
        ->where('location_id', $location->id)
        ->sum('quantity');
}

it('numbers a new count and lists the stock of the location and the places under it', function () {
    $product = InventoryHelper::product(['cost' => 5]);
    $shelf = Location::factory()->create([
        'name'       => 'Shelf 1',
        'type'       => LocationType::INTERNAL,
        'parent_id'  => $this->stock->id,
        'company_id' => $this->company->id,
    ]);
    InventoryHelper::stockUp($product, $this->stock, 10);
    InventoryHelper::stockUp($product, $shelf, 3);

    $count = $this->counts->create($this->company->id, $this->stock->id);

    $lines = StockCountLine::withoutGlobalScopes()->where('stock_count_id', $count->id)->where('product_id', $product->id)->get();

    // Changed on purpose, 2026-12-07 (owner: every document numbered like
    // INV-260411): CNT/2026/00001 became CNT-260001.
    expect($count->name)->toMatch('/^CNT-'.now()->format('y').'\d{4}$/')
        ->and($count->state)->toBe(StockCountState::DRAFT)
        ->and($lines)->toHaveCount(2)
        ->and((float) $lines->sum('expected_quantity'))->toBe(13.0)
        // Each line takes its count's company.
        ->and($lines->pluck('company_id')->unique()->all())->toBe([$this->company->id]);
});

it('applies every counted line as a stock adjustment, against the stock as it is now', function () {
    [$count, $product] = countOf(10);
    $line = $count->lines()->withoutGlobalScopes()->where('product_id', $product->id)->firstOrFail();

    $this->counts->recordCount($line, 7);
    $this->counts->submit($count->refresh());

    // Two more arrived after the count started: the shelf held 12 when
    // counted 7, so the adjustment is -5, not -3.
    ProductQuantity::withoutGlobalScopes()->where('product_id', $product->id)->where('location_id', $this->stock->id)->firstOrFail()
        ->update(['quantity' => 12, 'inventory_diff_quantity' => 2]);

    $this->counts->apply($count->refresh());

    expect($count->refresh()->state)->toBe(StockCountState::APPLIED)
        ->and($count->applied_by)->toBe(auth()->id())
        ->and($line->refresh()->applied_difference)->toBe(-5.0)
        ->and(onHandIn($product, $this->stock))->toBe(7.0)
        ->and(Product::withoutGlobalScopes()->find($product->id)->last_counted_at)->not->toBeNull()
        // Recorded as an adjustment move, like a count on the Quantities list.
        ->and(Move::withoutGlobalScopes()->where('product_id', $product->id)->where('is_inventory', true)->exists())->toBeTrue();

    // A second Apply (double click, retry) changes nothing.
    expect(fn () => $this->counts->apply($count->refresh()))->toThrow(ValidationException::class, __('inventories::stock-count.errors.not-submitted'));
    expect(onHandIn($product, $this->stock))->toBe(7.0);
});

it('leaves a line that was not counted as it is', function () {
    [$count, $product] = countOf(10);
    $other = InventoryHelper::product(['cost' => 2]);
    InventoryHelper::stockUp($other, $this->stock, 4);
    $this->counts->fill($count->refresh());

    $line = $count->lines()->withoutGlobalScopes()->where('product_id', $product->id)->firstOrFail();
    $this->counts->recordCount($line, 9);
    $this->counts->submit($count->refresh());
    $this->counts->apply($count->refresh());

    expect(onHandIn($other, $this->stock))->toBe(4.0)
        ->and(onHandIn($product, $this->stock))->toBe(9.0);
});

it('refuses to apply a count without the apply permission, even with counting rights', function () {
    [$count, $product] = countOf(10);
    $line = $count->lines()->withoutGlobalScopes()->firstOrFail();
    $this->counts->recordCount($line, 8);
    $this->counts->submit($count->refresh());

    FilamentHelper::actingAsCompanyUser($this->company, ['view_any_inventory_stock::count', 'view_inventory_stock::count', 'update_inventory_stock::count']);

    expect(fn () => $this->counts->apply($count->refresh()))
        ->toThrow(ValidationException::class, __('inventories::stock-count.errors.apply-permission'));

    expect($count->refresh()->state)->toBe(StockCountState::SUBMITTED)
        ->and(onHandIn($product, $this->stock))->toBe(10.0);
});

it('lets a member with the apply permission apply it', function () {
    [$count, $product] = countOf(10);
    $line = $count->lines()->withoutGlobalScopes()->firstOrFail();
    $this->counts->recordCount($line, 8);
    $this->counts->submit($count->refresh());

    FilamentHelper::actingAsCompanyUser($this->company, [StockCounts::PERMISSION_APPLY]);

    $this->counts->apply($count->refresh());

    expect(onHandIn($product, $this->stock))->toBe(8.0);
});

it('refuses a counted quantity once the count is submitted, and a negative one', function () {
    [$count] = countOf(10);
    $line = $count->lines()->withoutGlobalScopes()->firstOrFail();

    expect(fn () => $this->counts->recordCount($line, -1))
        ->toThrow(ValidationException::class, __('inventories::stock-count.errors.negative'));

    $this->counts->recordCount($line, 5);
    $this->counts->submit($count->refresh());

    expect(fn () => $this->counts->recordCount($line->refresh(), 6))
        ->toThrow(ValidationException::class, __('inventories::stock-count.errors.not-counting'));
});

it('refuses another company\'s location', function () {
    $other = Company::factory()->create();
    $foreign = Location::factory()->create(['type' => LocationType::INTERNAL, 'company_id' => $other->id]);

    expect(fn () => $this->counts->create($this->company->id, $foreign->id))
        ->toThrow(ValidationException::class, __('inventories::stock-count.errors.location'));
});

it('adds goods found that the count did not list', function () {
    [$count] = countOf(10);
    $found = InventoryHelper::product(['cost' => 3]);

    $this->counts->addLine($count->refresh(), $found->id, $this->stock->id, null, 4);
    $this->counts->submit($count->refresh());
    $this->counts->apply($count->refresh());

    expect(onHandIn($found, $this->stock))->toBe(4.0);
});

it('works out ABC classes from the last year of deliveries and keeps a class set by hand', function () {
    $fast = InventoryHelper::product(['cost' => 10]);
    $slow = InventoryHelper::product(['cost' => 1]);
    $idle = InventoryHelper::product(['cost' => 1]);
    $manual = InventoryHelper::product(['cost' => 1]);

    foreach ([[$fast, 90], [$slow, 5]] as [$product, $quantity]) {
        InventoryHelper::stockUp($product, $this->stock, $quantity);
        $delivery = InventoryHelper::delivery($this->warehouse, [[$product, $quantity]]);
        Inventory::confirmTransfer($delivery);
        Inventory::completeTransfer($delivery->refresh());
    }

    $this->counts->setClass(Product::withoutGlobalScopes()->find($manual->id), 'A');
    $this->counts->classify($this->company->id);

    $class = fn (Product $product) => Product::withoutGlobalScopes()->find($product->id)->abc_class;

    // 900 of 905 delivered value is the fast mover.
    expect($class($fast))->toBe('A')
        ->and($class($slow))->toBe('C')
        ->and($class($idle))->toBe('C')
        ->and($class($manual))->toBe('A');
});

it('creates cycle counts for products due, not for ones already being counted', function () {
    $due = InventoryHelper::product(['cost' => 5]);
    $recent = InventoryHelper::product(['cost' => 5]);
    $busy = InventoryHelper::product(['cost' => 5]);

    foreach ([$due, $recent, $busy] as $product) {
        InventoryHelper::stockUp($product, $this->stock, 3);
    }

    Product::withoutGlobalScopes()->whereKey($recent->id)->update(['last_counted_at' => now(), 'abc_class' => 'C', 'abc_class_manual' => true]);
    $this->counts->create($this->company->id, $this->stock->id, productIds: [$busy->id]);

    $made = $this->counts->createCycleCounts($this->company->id);
    $listed = StockCountLine::withoutGlobalScopes()->whereIn('stock_count_id', $made->pluck('id')->all())->pluck('product_id')->all();

    expect($made)->not->toBeEmpty()
        ->and($made->first()->kind)->toBe(StockCount::CYCLE)
        ->and($listed)->toContain($due->id)
        ->and($listed)->not->toContain($recent->id)
        ->and($listed)->not->toContain($busy->id);
});

it('opens the stock count list and a count', function () {
    [$count] = countOf(10);

    FilamentHelper::actingAs(['view_any_inventory_stock::count', 'view_inventory_stock::count']);

    Livewire::test(ListStockCounts::class)->assertOk()->assertSee($count->name);
    Livewire::test(ViewStockCount::class, ['record' => $count->id])->assertOk();
});

/**
 * U117: after Submit, whoever applies the count saw the lines in list order
 * and had to hunt for the big differences. A submitted count lists them by
 * the value of the difference, largest first, and can show only differences.
 */
it('lists a submitted count\'s lines by the value of the difference, largest first', function () {
    $cheap = InventoryHelper::product(['cost' => 1]);
    $dear = InventoryHelper::product(['cost' => 50]);
    $exact = InventoryHelper::product(['cost' => 100]);

    foreach ([$cheap, $dear, $exact] as $product) {
        InventoryHelper::stockUp($product, $this->stock, 10);
    }

    $count = $this->counts->create($this->company->id, $this->stock->id);
    $line = fn (Product $product): StockCountLine => $count->lines()->withoutGlobalScopes()->where('product_id', $product->id)->firstOrFail();

    $this->counts->recordCount($line($cheap), 0);
    $this->counts->recordCount($line($dear), 9);
    $this->counts->recordCount($line($exact), 10);
    $this->counts->submit($count->refresh());

    $table = Livewire::test(LinesRelationManager::class, ['ownerRecord' => $count->refresh(), 'pageClass' => ViewStockCount::class]);

    // dear: -1 x 50 = 50; cheap: -10 x 1 = 10; exact: 0.
    $table->assertCanSeeTableRecords([$line($dear), $line($cheap), $line($exact)], inOrder: true);

    $table->filterTable('differences')
        ->assertCanSeeTableRecords([$line($dear), $line($cheap)])
        ->assertCanNotSeeTableRecords([$line($exact)]);
});
