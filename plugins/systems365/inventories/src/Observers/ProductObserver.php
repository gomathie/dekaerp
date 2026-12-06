<?php

namespace Systems365\Inventory\Observers;

use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Models\Move;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Product;

class ProductObserver
{
    public function updating(Product $product): void
    {
        if (! Package::isPluginInstalled('inventories')) {
            return;
        }

        if (! $product->isDirty('uom_id')) {
            return;
        }

        if (! Move::where('product_id', $product->id)->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'data.uom_id' => __('inventories::observers/product.uom-change'),
        ]);
    }
}
