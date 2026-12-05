<?php

namespace Systems365\Support\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\CurrencyRate;

/**
 * @extends Factory<CurrencyRate>
 */
class CurrencyRateFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = CurrencyRate::class;

    public function definition(): array
    {
        return [
            'name'        => fake()->date(),
            'rate'        => fake()->randomFloat(6, 0.5, 2),
            'currency_id' => Currency::factory(),
            'creator_id'  => User::query()->value('id') ?? User::factory(),
        ];
    }
}
