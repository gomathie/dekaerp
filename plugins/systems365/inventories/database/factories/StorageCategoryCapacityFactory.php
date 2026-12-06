<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\PackageType;
use Systems365\Inventory\Models\StorageCategory;
use Systems365\Inventory\Models\StorageCategoryCapacity;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;

/**
 * @extends Factory<StorageCategoryCapacity>
 */
class StorageCategoryCapacityFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = StorageCategoryCapacity::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qty'                 => 10.0,
            'product_id'          => null,
            'storage_category_id' => StorageCategory::factory(),
            'package_type_id'     => null,
            'creator_id'          => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function forProduct(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => Product::factory(),
        ]);
    }

    public function forPackageType(): static
    {
        return $this->state(fn (array $attributes) => [
            'package_type_id' => PackageType::factory(),
        ]);
    }
}
