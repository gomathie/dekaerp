<?php

use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Product\Filament\Resources\PackagingResource\Pages\ManagePackagings;
use Systems365\Product\Models\Product;

require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-045f (upstream #1702, part): archived (soft-deleted) products and
 * variants are not offered when creating a packaging.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('products');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('offers active products but not archived variants in the packaging product picker', function (): void {
    FilamentHelper::actingAs(['view_any_product_packaging', 'create_product_packaging']);

    $active = Product::factory()->create(['name' => 'Active variant UF045F', 'type' => 'goods', 'company_id' => current_company_id()]);
    $archived = Product::factory()->create(['name' => 'Archived variant UF045F', 'type' => 'goods', 'company_id' => current_company_id()]);
    $archived->delete();

    Livewire::test(ManagePackagings::class)
        ->mountAction('create')
        ->assertSchemaComponentExists('product_id', checkComponentUsing: function ($select) use ($active, $archived): bool {
            $offered = $select->getOptions();

            return array_key_exists($active->id, $offered) && ! array_key_exists($archived->id, $offered);
        });
});
