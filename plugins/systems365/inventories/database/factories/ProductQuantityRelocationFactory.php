<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Package;
use Systems365\Inventory\Models\ProductQuantityRelocation;
use Systems365\Security\Models\User;

/**
 * @extends Factory<ProductQuantityRelocation>
 */
class ProductQuantityRelocationFactory extends Factory
{
    protected $model = ProductQuantityRelocation::class;

    public function definition(): array
    {
        return [
            'description'             => null,
            'destination_location_id' => Location::factory(),
            'destination_package_id'  => null,
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function withDescription(): static
    {
        return $this->state(fn (array $attributes) => [
            'description' => fake()->sentence(),
        ]);
    }

    public function withPackage(): static
    {
        return $this->state(fn (array $attributes) => [
            'destination_package_id' => Package::factory(),
        ]);
    }
}
