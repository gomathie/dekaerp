<?php

use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\Product;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';

const PRODUCTS_PRICE_LIST_JSON_STRUCTURE = [
    'id',
    'name',
    'kind',
    'currency_id',
    'company_id',
    'is_active',
];

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('products');
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function actingAsProductsPriceListApiUser(array $permissions = []): User
{
    $user = SecurityHelper::authenticateWithPermissions($permissions);

    $user->forceFill([
        'resource_permission' => PermissionType::GLOBAL,
    ])->saveQuietly();

    return $user;
}

function productsPriceListRoute(string $action, mixed $priceList = null): string
{
    $name = "admin.api.v1.products.price-lists.{$action}";

    return $priceList ? route($name, $priceList) : route($name);
}

it('requires authentication to list price lists', function () {
    $this->getJson(productsPriceListRoute('index'))
        ->assertUnauthorized();
});

it('forbids listing price lists without permission', function () {
    actingAsProductsPriceListApiUser();

    $this->getJson(productsPriceListRoute('index'))
        ->assertForbidden();
});

it('lists price lists for authorized users', function () {
    $user = actingAsProductsPriceListApiUser(['view_any_product_price::list']);
    $company = CompanyHelper::company();
    $user->forceFill(['default_company_id' => $company->id])->saveQuietly();
    CompanyHelper::actingAsCompanyUser($company, ['view_any_product_price::list']);

    PriceList::factory()->count(2)->create(['company_id' => $company->id, 'currency_id' => 1]);

    $this->getJson(productsPriceListRoute('index'))
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links']);
});

it('does not list another company\'s price list', function () {
    $own = CompanyHelper::company();
    $other = CompanyHelper::company();

    $foreign = PriceList::withoutEvents(fn () => PriceList::factory()->create([
        'company_id'  => $other->id,
        'currency_id' => 1,
        'name'        => 'Foreign list',
    ]));

    CompanyHelper::actingAsCompanyUser($own, ['view_any_product_price::list']);

    $ids = collect($this->getJson(productsPriceListRoute('index'))->assertOk()->json('data'))->pluck('id');

    expect($ids)->not->toContain($foreign->id);
});

it('shows a price list with its items', function () {
    $company = CompanyHelper::company();
    CompanyHelper::actingAsCompanyUser($company, ['view_any_product_price::list', 'view_product_price::list']);

    $product = Product::factory()->create(['company_id' => $company->id]);
    $list = PriceList::factory()->create([
        'company_id'  => $company->id,
        'currency_id' => 1,
        'kind'        => PriceListKind::PER_ITEM,
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $product->id,
        'min_quantity'  => 1,
        'fixed_price'   => 80,
    ]);

    $this->getJson(productsPriceListRoute('show', $list).'?include=items')
        ->assertOk()
        ->assertJsonPath('data.id', $list->id)
        ->assertJsonPath('data.items.0.product_id', $product->id)
        ->assertJsonStructure(['data' => PRODUCTS_PRICE_LIST_JSON_STRUCTURE]);
});

it('refuses creating a price list over the API', function () {
    actingAsProductsPriceListApiUser(['create_product_price::list', 'view_any_product_price::list']);

    $this->postJson(productsPriceListRoute('index'), [
        'name'        => 'Wholesale',
        'currency_id' => 1,
    ])->assertStatus(405);
});
