<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\PackageDestination;
use Systems365\Security\Models\User;

/**
 * @extends Factory<PackageDestination>
 */
class PackageDestinationFactory extends Factory
{
    protected $model = PackageDestination::class;

    public function definition(): array
    {
        return [
            'operation_id'            => Operation::factory(),
            'destination_location_id' => Location::factory(),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }
}
