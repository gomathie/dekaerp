<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Currency;

class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'currency_id'  => Currency::factory(),
            'creator_id'   => User::query()->value('id') ?? User::factory(),
            'account_type' => AccountType::ASSET_CURRENT,
            'name'         => fake()->words(3, true),
            'code'         => fake()->unique()->numerify('###'),
            'note'         => null,
            'deprecated'   => false,
            'reconcile'    => false,
            'non_trade'    => false,
        ];
    }

    public function receivable(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::ASSET_RECEIVABLE,
            'reconcile'    => true,
        ]);
    }

    public function payable(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::LIABILITY_PAYABLE,
            'reconcile'    => true,
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::EXPENSE,
        ]);
    }

    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => AccountType::INCOME,
        ]);
    }
}
