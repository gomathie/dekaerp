<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\FullReconcile;
use Systems365\Account\Models\Move;
use Systems365\Security\Models\User;

/**
 * @extends Factory<\App\Models\FullReconcile>
 */
class FullReconcileFactory extends Factory
{
    protected $model = FullReconcile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exchange_move_id' => null,
            'creator_id'       => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function withExchangeMove(): static
    {
        return $this->state(fn (array $attributes) => [
            'exchange_move_id' => Move::factory(),
        ]);
    }
}
