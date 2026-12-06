<?php

namespace Systems365\Sale\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Models\Product;
use Systems365\Sale\Models\OrderTemplate;
use Systems365\Sale\Models\OrderTemplateProduct;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<OrderTemplateProduct>
 */
class OrderTemplateProductFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = OrderTemplateProduct::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'              => fake()->sentence(3),
            'quantity'          => fake()->randomFloat(2, 1, 10),
            'display_type'      => null,
            'order_template_id' => OrderTemplate::factory(),
            'product_id'        => Product::factory(),
            'product_uom_id'    => UOM::factory(),
            'creator_id'        => User::query()->value('id') ?? User::factory(),
        ];
    }
}
