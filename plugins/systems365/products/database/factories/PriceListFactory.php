<?php

namespace Systems365\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Product\Models\PriceList;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<\App\Models\PriceList>
 */
class PriceListFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PriceList::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sort'        => fake()->randomNumber(2),
            'currency_id' => 1,
            'creator_id'  => 1,
            'name'        => fake()->name,
            'is_active'   => true,
        ];
    }
}
