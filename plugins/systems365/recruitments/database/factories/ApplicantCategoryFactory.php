<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\ApplicantCategory;
use Systems365\Security\Models\User;

/**
 * @extends Factory<ApplicantCategory>
 */
class ApplicantCategoryFactory extends Factory
{
    protected $model = ApplicantCategory::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->words(2, true),
            'color'      => fake()->hexColor(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
