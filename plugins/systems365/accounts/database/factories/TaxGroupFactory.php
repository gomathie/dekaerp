<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\TaxGroup;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Country;

class TaxGroupFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = TaxGroup::class;

    public function definition(): array
    {
        return [
            'sort'               => 0,
            'country_id'         => Country::factory(),
            'creator_id'         => User::query()->value('id') ?? User::factory(),
            'name'               => fake()->words(2, true),
            'preceding_subtotal' => 0,
        ];
    }
}
