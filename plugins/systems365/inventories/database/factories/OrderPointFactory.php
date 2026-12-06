<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\OrderPointTrigger;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\Route;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<OrderPoint>
 */
class OrderPointFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = OrderPoint::class;

    public function definition(): array
    {
        return [
            'name'                => fake()->words(2, true),
            'trigger'             => OrderPointTrigger::AUTOMATIC,
            'snoozed_until'       => null,
            'product_min_qty'     => 5.0,
            'product_max_qty'     => 50.0,
            'qty_multiple'        => 1.0,
            'qty_to_order_manual' => null,

            // Relationships
            'product_id'          => Product::factory(),
            'product_category_id' => null,
            'warehouse_id'        => Warehouse::factory(),
            'location_id'         => Location::factory(),
            'route_id'            => null,
            'creator_id'          => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function manual(): static
    {
        return $this->state(fn (array $attributes) => [
            'trigger'             => OrderPointTrigger::MANUAL,
            'qty_to_order_manual' => 10.0,
        ]);
    }

    public function withCategory(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_category_id' => Category::factory(),
        ]);
    }

    public function withRoute(): static
    {
        return $this->state(fn (array $attributes) => [
            'route_id' => Route::factory(),
        ]);
    }
}
