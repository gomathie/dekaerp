<?php

namespace Systems365\Analytic\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Analytic\Models\Record;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Record>
 */
class RecordFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Record::class;

    public function definition(): array
    {
        return [
            'type'        => fake()->randomElement(['revenue', 'expense', 'hours']),
            'name'        => fake()->words(3, true),
            'date'        => now(),
            'amount'      => 0,
            'unit_amount' => 0,

            // Relationships
            'partner_id' => null,
            'user_id'    => null,
            'creator_id' => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function revenue(): static
    {
        return $this->state(fn (array $attributes) => [
            'type'   => 'revenue',
            'amount' => fake()->randomFloat(2, 100, 10000),
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'type'   => 'expense',
            'amount' => fake()->randomFloat(2, 50, 5000),
        ]);
    }

    public function hours(): static
    {
        return $this->state(fn (array $attributes) => [
            'type'        => 'hours',
            'unit_amount' => fake()->randomFloat(2, 1, 10),
        ]);
    }

    public function withPartner(): static
    {
        return $this->state(fn (array $attributes) => [
            'partner_id' => Partner::query()->value('id') ?? Partner::factory(),
        ]);
    }

    public function withUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => User::query()->value('id') ?? User::factory(),
        ]);
    }
}
