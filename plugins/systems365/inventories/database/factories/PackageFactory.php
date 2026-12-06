<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\PackageUse;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Package;
use Systems365\Inventory\Models\PackageType;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Package::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->numerify('PKG-######'),
            'package_use' => PackageUse::REUSABLE,
            'pack_date'   => now(),

            // Relationships
            'package_type_id' => PackageType::factory(),
            'location_id'     => Location::factory(),
            'creator_id'      => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function disposable(): static
    {
        return $this->state(fn (array $attributes) => [
            'package_use' => PackageUse::DISPOSABLE,
        ]);
    }
}
