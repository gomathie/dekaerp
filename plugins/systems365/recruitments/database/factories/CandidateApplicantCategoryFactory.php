<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\ApplicantCategory;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Recruitment\Models\CandidateApplicantCategory;

/**
 * @extends Factory<CandidateApplicantCategory>
 */
class CandidateApplicantCategoryFactory extends Factory
{
    protected $model = CandidateApplicantCategory::class;

    public function definition(): array
    {
        return [
            'candidate_id'          => Candidate::factory(),
            'applicant_category_id' => ApplicantCategory::factory(),
        ];
    }
}
