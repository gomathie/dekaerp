<?php

namespace Systems365\Purchase\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Models\RequisitionLine;
use Systems365\Security\Models\User;

/**
 * @extends Factory<RequisitionLine>
 */
class RequisitionLineFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = RequisitionLine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'qty'        => fake()->numberBetween(1, 100),
            'price_unit' => fake()->randomFloat(2, 10, 1000),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
