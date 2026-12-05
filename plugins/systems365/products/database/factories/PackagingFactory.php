<?php

namespace Systems365\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Models\Packaging;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Packaging>
 */
class PackagingFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Packaging::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->name(),
            'qty'        => 1,
            'sort'       => 1,
            'product_id' => Product::factory(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
