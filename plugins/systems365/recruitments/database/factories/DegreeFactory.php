<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\Degree;
use Systems365\Security\Models\User;

/**
 * @extends Factory<Degree>
 */
class DegreeFactory extends Factory
{
    protected $model = Degree::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->randomElement(['Bachelor', 'Master', 'PhD', 'High School', 'Associate']),
            'sort'       => 1,
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
