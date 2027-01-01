<?php

use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Attribute;
use Systems365\Product\Models\AttributeOption;
use Systems365\Product\Models\Product;
use Systems365\Product\Models\ProductAttribute;
use Systems365\Product\Models\ProductAttributeValue;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-045e (upstream #1857): variant generation reads existing combinations
 * once, not once per candidate and variant (n(n+1)/2 queries before).
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('products');

    Package::$plugins = Plugin::all()->keyBy('name');
});

function productWithVariantAttributes(int $sizes, int $colours): Product
{
    $product = Product::factory()->create(['name' => 'Shirt']);

    foreach (['Size' => $sizes, 'Colour' => $colours] as $name => $count) {
        $attribute = Attribute::factory()->create(['name' => $name]);
        $productAttribute = ProductAttribute::factory()->create([
            'product_id'   => $product->id,
            'attribute_id' => $attribute->id,
        ]);

        for ($i = 1; $i <= $count; $i++) {
            $option = AttributeOption::factory()->create([
                'attribute_id' => $attribute->id,
                'name'         => $name.' '.$i,
            ]);

            ProductAttributeValue::query()->create([
                'product_id'           => $product->id,
                'attribute_id'         => $attribute->id,
                'product_attribute_id' => $productAttribute->id,
                'attribute_option_id'  => $option->id,
                'extra_price'          => 0,
            ]);
        }
    }

    return $product;
}

it('reads existing variant combinations once when regenerating 24 variants, and adds no duplicates', function () {
    $product = productWithVariantAttributes(4, 6);

    $product->generateVariants();

    $variantIds = Product::query()->where('parent_id', $product->id)->pluck('id')->sort()->values();
    expect($variantIds)->toHaveCount(24);

    $combinationReads = 0;
    DB::listen(function ($query) use (&$combinationReads) {
        if (str_starts_with(strtolower($query->sql), 'select') && str_contains($query->sql, 'products_product_combinations')) {
            $combinationReads++;
        }
    });

    $product->refresh()->generateVariants();

    expect($combinationReads)->toBeLessThanOrEqual(1)
        ->and(Product::query()->where('parent_id', $product->id)->pluck('id')->sort()->values()->all())
        ->toBe($variantIds->all())
        ->and(DB::table('products_product_combinations')->whereIn('product_id', $variantIds)->count())
        ->toBe(48);
});
