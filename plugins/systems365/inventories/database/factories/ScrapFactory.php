<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Scrap;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<Scrap>
 */
class ScrapFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Scrap::class;

    public function definition(): array
    {
        return [
            'name'             => fake()->numerify('SCRAP-######'),
            'origin'           => null,
            'state'            => ScrapState::DRAFT,
            'qty'              => 1,
            'should_replenish' => false,
            'closed_at'        => null,

            // Relationships
            'product_id'              => Product::factory(),
            'uom_id'                  => UOM::factory(),
            'lot_id'                  => null,
            'package_id'              => null,
            'partner_id'              => null,
            'operation_id'            => null,
            'source_location_id'      => Location::factory(),
            'destination_location_id' => Location::factory(),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'state'     => ScrapState::DONE,
            'closed_at' => now(),
        ]);
    }

    public function withLot(): static
    {
        return $this->state(fn (array $attributes) => [
            'lot_id' => Lot::factory(),
        ]);
    }

    public function withOperation(): static
    {
        return $this->state(fn (array $attributes) => [
            'operation_id' => Operation::factory(),
        ]);
    }
}
