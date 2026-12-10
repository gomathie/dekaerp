<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Enums\VehicleOwnership;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Support\Models\Company;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'registration_no' => strtoupper(fake()->unique()->bothify('??-####-??')),
            'name'            => fake()->words(2, true),
            'ownership'       => VehicleOwnership::OWNED,
            'capacity_kg'     => 1000,
            'capacity_m3'     => 8,
            'is_active'       => true,
            'company_id'      => fn () => Company::query()->value('id') ?? Company::factory(),
        ];
    }
}
