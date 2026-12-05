<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\JobPosition;
use Systems365\Recruitment\Models\Stage;
use Systems365\Recruitment\Models\StageJob;

/**
 * @extends Factory<StageJob>
 */
class StageJobFactory extends Factory
{
    protected $model = StageJob::class;

    public function definition(): array
    {
        return [
            'stage_id' => Stage::factory(),
            'job_id'   => JobPosition::factory(),
        ];
    }
}
