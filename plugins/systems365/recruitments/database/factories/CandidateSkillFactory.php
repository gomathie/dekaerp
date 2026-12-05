<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Employee\Models\Skill;
use Systems365\Employee\Models\SkillLevel;
use Systems365\Employee\Models\SkillType;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Recruitment\Models\CandidateSkill;
use Systems365\Security\Models\User;

/**
 * @extends Factory<CandidateSkill>
 */
class CandidateSkillFactory extends Factory
{
    protected $model = CandidateSkill::class;

    public function definition(): array
    {
        return [
            'skill_id'       => Skill::factory(),
            'skill_level_id' => SkillLevel::factory(),
            'skill_type_id'  => SkillType::factory(),
            'user_id'        => null,
            'creator_id'     => User::query()->value('id') ?? User::factory(),
            'candidate_id'   => Candidate::factory(),
        ];
    }

    public function withUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => User::query()->value('id') ?? User::factory(),
        ]);
    }
}
