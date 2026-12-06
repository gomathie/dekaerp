<?php

namespace Systems365\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Models\Attribute;
use Systems365\Product\Models\Product;
use Systems365\Product\Models\ProductAttribute;
use Systems365\Security\Models\User;

/**
 * @extends Factory<ProductAttribute>
 */
class ProductAttributeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProductAttribute::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sort'         => fake()->randomNumber(),
            'product_id'   => Product::factory(),
            'attribute_id' => Attribute::factory(),
            'creator_id'   => User::query()->value('id') ?? User::factory(),
        ];
    }
}
