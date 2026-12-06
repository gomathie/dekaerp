<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\RoundingMethod;
use Systems365\Account\Enums\RoundingStrategy;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\CashRounding;
use Systems365\Security\Models\User;

class CashRoundingFactory extends Factory
{
    protected $model = CashRounding::class;

    public function definition(): array
    {
        return [
            'strategy'          => RoundingStrategy::BIGGEST_TAX,
            'rounding_method'   => RoundingMethod::HALF_UP,
            'name'              => fake()->words(2, true),
            'rounding'          => 0.05,
            'profit_account_id' => Account::factory(),
            'loss_account_id'   => Account::factory(),
            'creator_id'        => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function addInvoiceLines(): static
    {
        return $this->state(fn (array $attributes) => [
            'strategy' => RoundingStrategy::ADD_INVOICE_LINE,
        ]);
    }
}
