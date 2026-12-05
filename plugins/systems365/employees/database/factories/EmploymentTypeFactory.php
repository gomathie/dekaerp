<?php

namespace Systems365\Employee\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Employee\Models\EmploymentType;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Country;

class EmploymentTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EmploymentType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->name,
            'country_id' => Country::factory(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
            'code'       => fake()->word,
            'sequence'   => fake()->numberBetween(1, 100),
            'sort'       => fake()->numberBetween(1, 100),
        ];
    }
}
