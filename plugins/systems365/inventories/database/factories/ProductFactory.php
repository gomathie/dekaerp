<?php

namespace Systems365\Inventory\Database\Factories;

use Systems365\Inventory\Models\Product;
use Systems365\Product\Database\Factories\ProductFactory as BaseProductFactory;

/**
 * @extends BaseProductFactory<Product>
 */
class ProductFactory extends BaseProductFactory
{
    protected $model = Product::class;
}
