<?php

namespace Systems365\Project\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\TaskStage;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<TaskStage>
 */
class TaskStageFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TaskStage::class;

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
            'project_id'   => Project::factory(),
            'user_id'      => User::query()->value('id') ?? User::factory(),
            'creator_id'   => User::query()->value('id') ?? User::factory(),
        ];
    }
}
