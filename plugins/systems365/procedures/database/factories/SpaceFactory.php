<?php

namespace Systems365\Procedure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Procedure\Models\Space;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Space>
 */
class SpaceFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Space::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'icon' => null,
            'sort' => 0,
        ];
    }
}
