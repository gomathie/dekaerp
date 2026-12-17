<?php

use Illuminate\Support\Facades\DB;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\Product;
use Systems365\Product\Services\PriceResolver;
use Systems365\Product\Services\ResolvedPrice;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/*
 * Plan 09 PL-2: the one rule for a sales line's starting price (PL-D2,
 * PL-D3, PL-D5). Every document form and API calls PriceResolver.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('products');
    SecurityHelper::disableUserEvents();

    $this->company = CompanyHelper::company(['currency_id' => 1]);
    CompanyHelper::actingAsCompanyUser($this->company);

    $this->product = Product::factory()->create(['price' => 100, 'cost' => 40, 'company_id' => $this->company->id]);
    $this->customer = Partner::factory()->create(['company_id' => $this->company->id]);
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function priceListFor(Partner $customer, array $attributes = []): PriceList
{
    $list = PriceList::factory()->create(array_merge(['currency_id' => 1, 'kind' => PriceListKind::PER_ITEM], $attributes));

    CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);

    return $list;
}

function resolvePrice(object $test, float $quantity = 1, int $currencyId = 1, ?float $typed = null): ResolvedPrice
{
    return (new PriceResolver)->resolve($test->product, $quantity, $test->product->uom_id, $test->company->id, $currencyId, $test->customer->id, $typed);
}

it('uses the product price when the customer has no price list', function () {
    $price = resolvePrice($this);

    expect($price->price)->toBe(100.0)
        ->and($price->source)->toBe(ResolvedPrice::SOURCE_PRODUCT)
        ->and($price->priceListId)->toBeNull();
});

it('uses a per-item price from the customer\'s list', function () {
    $list = priceListFor($this->customer);
    PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $this->product->id, 'min_quantity' => 0, 'fixed_price' => 80]);

    $price = resolvePrice($this);

    expect($price->price)->toBe(80.0)
        ->and($price->source)->toBe(ResolvedPrice::SOURCE_PRICE_LIST)
        ->and($price->priceListId)->toBe($list->id);
});

it('takes the highest volume tier the quantity reaches', function () {
    $list = priceListFor($this->customer);

    foreach ([[0, 80], [10, 70], [50, 60]] as [$minimum, $fixed]) {
        PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $this->product->id, 'min_quantity' => $minimum, 'fixed_price' => $fixed]);
    }

    expect(resolvePrice($this, 9)->price)->toBe(80.0)
        ->and(resolvePrice($this, 10)->price)->toBe(70.0)
        ->and(resolvePrice($this, 49)->price)->toBe(70.0)
        ->and(resolvePrice($this, 500)->price)->toBe(60.0);
});

it('uses the product price for a product the list does not name', function () {
    priceListFor($this->customer);

    expect(resolvePrice($this)->price)->toBe(100.0)
        ->and(resolvePrice($this)->source)->toBe(ResolvedPrice::SOURCE_PRODUCT);
});

it('applies a percentage markup and a markdown to the sale price', function () {
    $list = priceListFor($this->customer, ['kind' => PriceListKind::PERCENTAGE, 'percentage' => 15]);

    expect(resolvePrice($this)->price)->toBe(115.0);

    $list->update(['percentage' => -20]);

    expect((new PriceResolver)->resolve($this->product, 1, null, $this->company->id, 1, $this->customer->id)->price)->toBe(80.0);
});

it('never returns a negative price', function () {
    priceListFor($this->customer, ['kind' => PriceListKind::PERCENTAGE, 'percentage' => -150]);

    expect(resolvePrice($this)->price)->toBe(0.0);
});

it('ignores a per-item list in another currency and says why', function () {
    $list = priceListFor($this->customer, ['currency_id' => 2]);
    PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $this->product->id, 'min_quantity' => 0, 'fixed_price' => 5]);

    $price = resolvePrice($this, 1, 3);

    expect($price->source)->toBe(ResolvedPrice::SOURCE_PRODUCT)
        ->and($price->reason)->toBe(ResolvedPrice::REASON_OTHER_CURRENCY)
        ->and($price->price)->not->toBe(5.0);
});

it('ignores an archived or switched-off list', function () {
    $list = priceListFor($this->customer);
    PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $this->product->id, 'min_quantity' => 0, 'fixed_price' => 80]);

    $list->update(['is_active' => false]);
    expect(resolvePrice($this)->price)->toBe(100.0);

    $list->update(['is_active' => true]);
    $list->delete();
    expect(resolvePrice($this)->price)->toBe(100.0);
});

it('keeps a typed price', function () {
    $list = priceListFor($this->customer);
    PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $this->product->id, 'min_quantity' => 0, 'fixed_price' => 80]);

    $price = resolvePrice($this, 1, 1, 123.45);

    expect($price->price)->toBe(123.45)
        ->and($price->source)->toBe(ResolvedPrice::SOURCE_TYPED);
});

it('ignores another company\'s list even for staff who see every company', function () {
    $other = CompanyHelper::company(['currency_id' => 1]);

    $foreign = CompanyHelper::asNobody(fn () => PriceList::factory()->create(['company_id' => $other->id, 'currency_id' => 1, 'kind' => PriceListKind::PERCENTAGE, 'percentage' => 50]));

    // A corrupt assignment, written past every model check: the resolver's
    // own company filter must still refuse the foreign list.
    DB::table('products_partner_price_lists')->insert([
        'company_id'    => $this->company->id,
        'partner_id'    => $this->customer->id,
        'price_list_id' => $foreign->id,
        'created_at'    => now(),
        'updated_at'    => now(),
    ]);

    // Staff who see every company: the filter is the resolver's, not the scope's.
    SecurityHelper::authenticateWithPermissions([], bypassCompanyScope: true);

    expect(resolvePrice($this)->price)->toBe(100.0);
});
