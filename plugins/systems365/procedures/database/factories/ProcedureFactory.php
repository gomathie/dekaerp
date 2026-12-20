<?php

namespace Systems365\Procedure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * Test data only: real procedures are written by ProcedureWriter, which
 * repeats every guard. A procedure takes its folder's company.
 *
 * @extends Factory<Procedure>
 */
class ProcedureFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Procedure::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'folder_id'        => Folder::factory(),
            'title'            => fake()->sentence(4),
            'summary'          => fake()->sentence(),
            'difficulty'       => Difficulty::EASY,
            'minutes'          => 30,
            'check_every_days' => 90,
            'state'            => ProcedureState::DRAFT,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'state'        => ProcedureState::PUBLISHED,
            'published_at' => now(),
        ]);
    }
}
