<?php

namespace Systems365\Product\Observers;

use Exception;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\UOM;

class UOMObserver
{
    public function deleting(UOM $uom): void
    {
        if (! Package::isPluginInstalled('products')) {
            return;
        }

        // UOMs are shared setup data; deleting one must detect a product from
        // any company instead of treating a hidden product as unused.
        $product = Product::withoutGlobalScopes()->withTrashed()
            ->where(fn ($query) => $query->where('uom_id', $uom->id)->orWhere('uom_po_id', $uom->id))
            ->first();

        if (! $product) {
            return;
        }

        throw new Exception(__('products::observers/uom.in-use', [
            'uom'     => $uom->name,
            'product' => $product->name,
        ]));
    }
}
