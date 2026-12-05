<?php

namespace Systems365\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type'                 => ProductType::GOODS,
            'name'                 => fake()->name(),
            'barcode'              => fake()->ean13(),
            'price'                => fake()->randomFloat(2, 0, 100),
            'cost'                 => fake()->randomFloat(2, 0, 100),
            'volume'               => fake()->randomFloat(2, 0, 100),
            'weight'               => fake()->randomFloat(2, 0, 100),
            'description'          => fake()->sentence(),
            'description_purchase' => fake()->sentence(),
            'description_sale'     => fake()->sentence(),
            'enable_sales'         => true,
            'sort'                 => fake()->randomNumber(),
            'category_id'          => Category::factory(),
            'uom_id'               => UOM::factory(),
            'uom_po_id'            => UOM::factory(),
            'creator_id'           => User::query()->value('id') ?? User::factory(),
        ];
    }
}
