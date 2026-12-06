<?php

namespace Systems365\Partner\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Partner\Models\BankAccount;
use Systems365\Partner\Models\Title;
use Systems365\Security\Models\User;

/**
 * @extends Factory<BankAccount>
 */
class TitleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Title::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'       => fake()->name(),
            'short_name' => fake()->name(),
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }
}
