<?php

namespace Systems365\Support\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\UTMSource;

/**
 * @extends Factory<UTMSource>
 */
class UTMSourceFactory extends Factory
{
    protected $model = UTMSource::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->words(2, true),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
