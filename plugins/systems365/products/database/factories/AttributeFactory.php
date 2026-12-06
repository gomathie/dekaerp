<?php

namespace Systems365\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Enums\AttributeType;
use Systems365\Product\Models\Attribute;
use Systems365\Security\Models\User;

/**
 * @extends Factory<Attribute>
 */
class AttributeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Attribute::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->name(),
            'type'       => AttributeType::RADIO,
            'sort'       => fake()->randomNumber(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
