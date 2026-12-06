<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\FullReconcile;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Currency;

/**
 * @extends Factory<\App\Models\PartialReconcile>
 */
class PartialReconcileFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PartialReconcile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 10, 1000);

        return [
            'debit_move_id'          => MoveLine::factory(),
            'credit_move_id'         => MoveLine::factory(),
            'full_reconcile_id'      => null,
            'exchange_move_id'       => null,
            'debit_currency_id'      => Currency::factory(),
            'credit_currency_id'     => Currency::factory(),
            'creator_id'             => User::query()->value('id') ?? User::factory(),
            'max_date'               => fake()->date(),
            'amount'                 => $amount,
            'debit_amount_currency'  => $amount,
            'credit_amount_currency' => $amount,
        ];
    }

    public function fullReconciled(): static
    {
        return $this->state(fn (array $attributes) => [
            'full_reconcile_id' => FullReconcile::factory(),
        ]);
    }
}
