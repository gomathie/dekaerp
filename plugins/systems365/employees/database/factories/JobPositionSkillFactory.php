<?php

namespace Systems365\Employee\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Employee\Models\EmployeeJobPosition;
use Systems365\Employee\Models\JobPositionSkill;
use Systems365\Employee\Models\Skill;

/**
 * @extends Factory<JobPositionSkill>
 */
class JobPositionSkillFactory extends Factory
{
    protected $model = JobPositionSkill::class;

    public function definition(): array
    {
        return [
            'job_position_id' => EmployeeJobPosition::factory(),
            'skill_id'        => Skill::factory(),
        ];
    }
}
