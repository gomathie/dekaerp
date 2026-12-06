<?php

namespace Systems365\Partner\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Partner\Models\Tag;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Tag::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->words(2, true),
            'color'      => fake()->hexColor(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
