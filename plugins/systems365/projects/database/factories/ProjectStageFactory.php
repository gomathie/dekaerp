<?php

namespace Systems365\Project\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Project\Models\ProjectStage;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<ProjectStage>
 */
class ProjectStageFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProjectStage::class;

    /**
     * Define the model's default state.
     *
     * @return array<string => , mixed>
     */
    public function definition(): array
    {
        return [
            'name'         => fake()->name(),
            'sort'         => fake()->randomNumber(),
            'is_active'    => true,
            'is_collapsed' => false,
            'creator_id'   => User::query()->value('id') ?? User::factory(),
        ];
    }
}
