<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<Lot>
 */
class LotFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Lot::class;

    public function definition(): array
    {
        return [
            'name'            => fake()->unique()->numerify('LOT-######'),
            'description'     => null,
            'reference'       => null,
            'properties'      => null,
            'expiry_reminded' => false,
            'expiration_date' => null,
            'use_date'        => null,
            'removal_date'    => null,
            'alert_date'      => null,

            // Relationships
            'product_id'  => Product::factory(),
            'uom_id'      => UOM::factory(),
            'location_id' => null,
            'creator_id'  => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function withExpiration(): static
    {
        return $this->state(fn (array $attributes) => [
            'expiration_date' => now()->addYear(),
            'use_date'        => now()->addMonths(11),
            'removal_date'    => now()->addYear(),
            'alert_date'      => now()->addMonths(11),
        ]);
    }

    public function withLocation(): static
    {
        return $this->state(fn (array $attributes) => [
            'location_id' => Location::factory(),
        ]);
    }
}
