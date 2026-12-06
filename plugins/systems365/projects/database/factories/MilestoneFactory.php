<?php

namespace Systems365\Project\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Project\Models\Milestone;
use Systems365\Project\Models\Project;
use Systems365\Security\Models\User;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Milestone::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'         => fake()->name(),
            'deadline'     => fake()->date(),
            'is_completed' => fake()->boolean(),
            'completed_at' => fake()->date(),
            'project_id'   => Project::factory(),
            'creator_id'   => User::query()->value('id') ?? User::factory(),
        ];
    }
}
