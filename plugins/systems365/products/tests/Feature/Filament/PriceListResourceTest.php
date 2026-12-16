<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource as InvoicePriceListResource;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Filament\Resources\PriceListResource;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\CreatePriceList;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\EditPriceList;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\Product;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource as SalePriceListResource;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * Plan 11 PL-3: price list screens. The products base stays off the menu
 * (PluginEntitlementTest pins that). Sales and Invoices show it under
 * Configuration.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    TestBootstrapHelper::ensurePluginInstalled('sales');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('generates the price list permissions Shield expects', function (): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => collect($resource['permissions'] ?? [])
            ->map(fn (mixed $permission): ?string => is_array($permission) ? ($permission['key'] ?? null) : (is_string($permission) ? $permission : null))
            ->filter()
            ->values()
            ->all())
        ->filter(fn (string $name): bool => str_contains($name, 'product_price::list'))
        ->values()
        ->all();

    expect($generated)->toContain('view_any_product_price::list')
        ->and($generated)->toContain('view_product_price::list')
        ->and($generated)->toContain('create_product_price::list')
        ->and($generated)->toContain('update_product_price::list');
});

it('keeps the products price list resource off the menu and shows it under invoices and sales', function (): void {
    expect(PriceListResource::shouldRegisterNavigation())->toBeFalse()
        ->and(InvoicePriceListResource::shouldRegisterNavigation())->toBeTrue()
        ->and(SalePriceListResource::shouldRegisterNavigation())->toBeTrue();
});

it('creates a price list with a per-item row', function (): void {
    $company = CompanyHelper::company();

    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_product_price::list', 'view_product_price::list',
        'create_product_price::list', 'update_product_price::list',
    ]);

    $product = Product::factory()->create(['company_id' => $company->id]);

    Livewire::test(CreatePriceList::class)
        ->fillForm([
            'name'        => 'Wholesale',
            'currency_id' => 1,
            'kind'        => PriceListKind::PER_ITEM->value,
            'is_active'   => true,
            'items'       => [
                [
                    'product_id'    => $product->id,
                    'min_quantity'  => 1,
                    'fixed_price'   => 80,
                ],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $list = PriceList::query()->where('name', 'Wholesale')->firstOrFail();

    expect($list->company_id)->toBe($company->id)
        ->and(PriceListItem::query()->where('price_list_id', $list->id)->where('product_id', $product->id)->value('fixed_price'))->toEqual(80);
});

it('edits a price list and archives it', function (): void {
    $company = CompanyHelper::company();

    FilamentHelper::actingAsCompanyUser($company, [
        'view_any_product_price::list', 'view_product_price::list',
        'update_product_price::list',
    ]);

    $list = PriceList::factory()->create([
        'company_id'  => $company->id,
        'currency_id' => 1,
        'name'        => 'Old list',
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
    ]);

    Livewire::test(EditPriceList::class, ['record' => $list->getKey()])
        ->fillForm(['name' => 'Renamed list', 'is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($list->refresh()->name)->toBe('Renamed list')
        ->and($list->is_active)->toBeFalse();
});

it('lists price lists for a user who may view them', function (): void {
    $company = CompanyHelper::company();

    FilamentHelper::actingAsCompanyUser($company, ['view_any_product_price::list']);

    $list = PriceList::factory()->create(['company_id' => $company->id, 'currency_id' => 1]);

    Livewire::test(ListPriceLists::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$list]);
});
