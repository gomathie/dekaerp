<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\ApplicantApplicantCategory;
use Systems365\Recruitment\Models\ApplicantCategory;

/**
 * @extends Factory<ApplicantApplicantCategory>
 */
class ApplicantApplicantCategoryFactory extends Factory
{
    protected $model = ApplicantApplicantCategory::class;

    public function definition(): array
    {
        return [
            'applicant_id'          => Applicant::factory(),
            'applicant_category_id' => ApplicantCategory::factory(),
        ];
    }
}
