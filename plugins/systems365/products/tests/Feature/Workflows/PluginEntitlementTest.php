<?php

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Product\Filament\Resources\PriceListResource;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Services\CompanyCategoryProvisioner;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    PluginAccess::flush();
});

function setProductsEntitlement(Company $company, bool $enabled): void
{
    $plugin = Plugin::query()->where('name', 'products')->firstOrFail();

    if ($enabled) {
        DB::table('company_plugin')->insertOrIgnore([
            'company_id' => $company->getKey(),
            'plugin_id'  => $plugin->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    } else {
        DB::table('company_plugin')
            ->where('company_id', $company->getKey())
            ->where('plugin_id', $plugin->getKey())
            ->delete();
    }

    PluginAccess::flush();
}

it('enforces the products entitlement across UI API policies and services', function (): void {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();
    setProductsEntitlement($companyA, true);
    setProductsEntitlement($companyB, true);
    FilamentHelper::actingAsCompanyUser([$companyA, $companyB], [
        'view_any_product_category',
        'view_any_product_price::list',
    ]);
    CompanyHelper::setActive([$companyA->getKey()]);
    $priceList = PriceList::factory()->create(['company_id' => $companyA->getKey()]);
    $plugin = Plugin::query()->where('name', 'products')->firstOrFail();

    expect($plugin->is_installed)->toBeTrue()
        ->and(PluginAccess::enabledFor('products', $companyA->getKey()))->toBeTrue()
        ->and(PriceListResource::shouldRegisterNavigation())->toBeFalse();

    Livewire::test(ListPriceLists::class)->assertOk();
    $this->getJson(route('admin.api.v1.products.categories.index'))->assertOk();

    setProductsEntitlement($companyA, false);

    expect(PriceListResource::canAccess())->toBeFalse()
        ->and(PriceList::withoutGlobalScopes()->whereKey($priceList)->exists())->toBeTrue()
        ->and(PluginAccess::enabledFor('products', $companyB->getKey()))->toBeTrue();

    Livewire::test(ListPriceLists::class)->assertForbidden();
    $this->getJson(route('admin.api.v1.products.categories.index'))->assertForbidden();

    CompanyHelper::setActive([$companyB->getKey()]);

    expect(PriceListResource::canAccess())->toBeTrue();
    $this->getJson(route('admin.api.v1.products.categories.index'))->assertOk();

    CompanyHelper::setActive([$companyA->getKey()]);

    expect(app(CompanyCategoryProvisioner::class)->provision($companyA))
        ->toBeInstanceOf(Category::class);

    setProductsEntitlement($companyA, true);

    expect(PriceListResource::canAccess())->toBeTrue();
    Livewire::test(ListPriceLists::class)->assertOk();
    $this->getJson(route('admin.api.v1.products.categories.index'))->assertOk();
});
