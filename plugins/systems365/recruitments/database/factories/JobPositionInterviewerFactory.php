<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\JobPosition;
use Systems365\Recruitment\Models\JobPositionInterviewer;
use Systems365\Security\Models\User;

/**
 * @extends Factory<JobPositionInterviewer>
 */
class JobPositionInterviewerFactory extends Factory
{
    protected $model = JobPositionInterviewer::class;

    public function definition(): array
    {
        return [
            'job_position_id' => JobPosition::factory(),
            'user_id'         => User::query()->value('id') ?? User::factory(),
        ];
    }
}
