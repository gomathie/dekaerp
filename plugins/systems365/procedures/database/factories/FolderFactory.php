<?php

namespace Systems365\Procedure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Space;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * A folder takes its space's company in its own saving hook; give the space
 * (or Space::factory()->company($company)) rather than a company.
 *
 * @extends Factory<Folder>
 */
class FolderFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Folder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'space_id'  => Space::factory(),
            'parent_id' => null,
            'name'      => fake()->unique()->words(2, true),
            'sort'      => 0,
        ];
    }
}
