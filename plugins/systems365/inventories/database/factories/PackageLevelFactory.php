<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Package;
use Systems365\Inventory\Models\PackageLevel;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<PackageLevel>
 */
class PackageLevelFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PackageLevel::class;

    public function definition(): array
    {
        return [
            'package_id'              => Package::factory(),
            'operation_id'            => Operation::factory(),
            'destination_location_id' => Location::factory(),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }
}
