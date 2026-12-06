<?php

namespace Systems365\Purchase\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Purchase\Models\OrderGroup;
use Systems365\Security\Models\User;

/**
 * @extends Factory<OrderGroup>
 */
class OrderGroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = OrderGroup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->name(),
            'sort'       => fake()->randomNumber(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
