<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Models\Product as AccountProduct;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Attribute;
use Systems365\Product\Models\AttributeOption;
use Systems365\Product\Models\ProductAttribute;
use Systems365\Product\Models\ProductAttributeValue;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-047 (upstream #1928): Generate variants copied price, unit and category
 * but not the parent's taxes, and tax lookup reads only the variant's own, so
 * every variant was sold and bought without VAT.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();
});

it('gives generated variants the parent product\'s sales and purchase taxes', function () {
    $salesTax = AccountHelper::tax(15);
    $purchaseTax = AccountHelper::tax(15, type: TypeTaxUse::PURCHASE);

    $product = AccountHelper::product(['name' => 'T-Shirt', 'price' => 50]);
    $product = AccountProduct::query()->findOrFail($product->id);
    $product->productTaxes()->sync([$salesTax->id]);
    $product->supplierTaxes()->sync([$purchaseTax->id]);

    $attribute = Attribute::factory()->create(['name' => 'Size']);
    $productAttribute = ProductAttribute::factory()->create([
        'product_id'   => $product->id,
        'attribute_id' => $attribute->id,
    ]);

    foreach (['S', 'M'] as $size) {
        $option = AttributeOption::factory()->create(['attribute_id' => $attribute->id, 'name' => $size]);

        ProductAttributeValue::query()->create([
            'product_id'           => $product->id,
            'attribute_id'         => $attribute->id,
            'product_attribute_id' => $productAttribute->id,
            'attribute_option_id'  => $option->id,
            'extra_price'          => 0,
        ]);
    }

    $product->generateVariants();

    $variants = AccountProduct::query()->where('parent_id', $product->id)->get();

    expect($variants)->toHaveCount(2);

    foreach ($variants as $variant) {
        expect($variant->productTaxes()->pluck('accounts_taxes.id')->all())->toBe([$salesTax->id])
            ->and($variant->supplierTaxes()->pluck('accounts_taxes.id')->all())->toBe([$purchaseTax->id]);
    }
});
