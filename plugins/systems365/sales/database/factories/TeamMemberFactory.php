<?php

namespace Systems365\Sale\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Sale\Models\Team;
use Systems365\Sale\Models\TeamMember;
use Systems365\Security\Models\User;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TeamMember::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'user_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
