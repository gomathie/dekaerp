<?php

namespace Systems365\Recruitment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Recruitment\Models\RefuseReason;
use Systems365\Security\Models\User;

/**
 * @extends Factory<RefuseReason>
 */
class RefuseReasonFactory extends Factory
{
    protected $model = RefuseReason::class;

    public function definition(): array
    {
        return [
            'name'       => fake()->words(3, true),
            'sort'       => 1,
            'template'   => null,
            'is_active'  => true,
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function withTemplate(): static
    {
        return $this->state(fn (array $attributes) => [
            'template' => fake()->paragraph(),
        ]);
    }
}
