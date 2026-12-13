<?php

use Illuminate\Validation\ValidationException;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\Product;
use Systems365\Product\Services\PriceResolver;
use Systems365\Support\Exceptions\CrossCompanyException;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/*
 * Plan 12 PL-D1 and PL-D6: a price list, its rows and its customers all stay
 * inside one company.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('products');
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

it('refuses a price list with no company', function () {
    // Built by hand: the factory fills a company on purpose.
    CompanyHelper::asNobody(fn () => CompanyHelper::withoutCompanyContext(
        fn () => (new PriceList(['name' => 'Wholesale', 'currency_id' => 1]))->save()
    ));
})->throws(ValidationException::class, 'A price list must belong to a company.');

it('refuses a list in a company the user is not a member of', function () {
    $own = CompanyHelper::company();
    $other = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($own);

    PriceList::factory()->create(['company_id' => $other->id, 'currency_id' => 1]);
})->throws(CrossCompanyException::class);

it('refuses another company\'s product on a list', function () {
    $own = CompanyHelper::company();
    $other = CompanyHelper::company();

    $foreignProduct = CompanyHelper::asNobody(fn () => Product::factory()->create(['company_id' => $other->id]));

    CompanyHelper::actingAsCompanyUser($own);
    $list = PriceList::factory()->create(['currency_id' => 1]);

    PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $foreignProduct->id, 'fixed_price' => 10]);
})->throws(ValidationException::class, 'This product belongs to another company.');

it('refuses assigning a list to another company\'s contact', function () {
    $own = CompanyHelper::company();
    $other = CompanyHelper::company();

    $foreignCustomer = CompanyHelper::asNobody(fn () => Partner::factory()->create(['company_id' => $other->id]));

    CompanyHelper::actingAsCompanyUser($own);
    $list = PriceList::factory()->create(['currency_id' => 1]);

    CustomerPriceList::create(['partner_id' => $foreignCustomer->id, 'price_list_id' => $list->id]);
})->throws(ValidationException::class, 'This contact belongs to another company.');

it('files an assignment and a price row under the list\'s company', function () {
    $own = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($own);
    $list = PriceList::factory()->create(['currency_id' => 1]);
    $product = Product::factory()->create();
    $customer = Partner::factory()->create();

    $row = PriceListItem::create(['price_list_id' => $list->id, 'product_id' => $product->id, 'fixed_price' => 10]);
    $assignment = CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);

    expect($row->company_id)->toBe($own->id)
        ->and($assignment->company_id)->toBe($own->id);
});

it('gives a shared contact a different list in each company', function () {
    $first = CompanyHelper::company(['currency_id' => 1]);
    $second = CompanyHelper::company(['currency_id' => 1]);

    $shared = CompanyHelper::asNobody(function () {
        $partner = Partner::factory()->create();
        $partner->forceFill(['company_id' => null])->saveQuietly();

        return $partner;
    });

    $lists = [];

    foreach ([$first, $second] as $company) {
        CompanyHelper::actingAsCompanyUser($company);
        $lists[$company->id] = PriceList::factory()->create(['currency_id' => 1]);
        CustomerPriceList::create(['partner_id' => $shared->id, 'price_list_id' => $lists[$company->id]->id]);
    }

    $resolver = new PriceResolver;

    expect($resolver->customerList($first->id, $shared->id)?->id)->toBe($lists[$first->id]->id)
        ->and($resolver->customerList($second->id, $shared->id)?->id)->toBe($lists[$second->id]->id);
});
