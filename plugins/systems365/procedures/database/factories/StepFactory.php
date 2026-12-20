<?php

namespace Systems365\Procedure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * A step takes its procedure's company.
 *
 * @extends Factory<Step>
 */
class StepFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Step::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'procedure_id' => Procedure::factory(),
            'sort'         => 1,
            'title'        => fake()->sentence(3),
            'body'         => fake()->paragraph(),
            'command'      => null,
        ];
    }
}
