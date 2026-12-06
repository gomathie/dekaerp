<?php

namespace Systems365\Support\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\State;

/**
 * @extends Factory<State>
 */
class StateFactory extends Factory
{
    protected $model = State::class;

    public function definition(): array
    {
        return [
            'code'       => fake()->unique()->stateAbbr(),
            'name'       => fake()->state(),
            'country_id' => Country::factory(),
        ];
    }
}
