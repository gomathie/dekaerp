<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Package;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<MoveLine>
 */
class MoveLineFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = MoveLine::class;

    public function definition(): array
    {
        return [
            'lot_name'            => null,
            'state'               => MoveState::DRAFT,
            'reference'           => null,
            'picking_description' => null,
            'qty'                 => 1,
            'uom_qty'             => 1,
            'is_picked'           => false,
            'scheduled_at'        => now(),

            // Relationships
            'move_id'                 => Move::factory(),
            'operation_id'            => Operation::factory(),
            'product_id'              => Product::factory(),
            'uom_id'                  => UOM::factory(),
            'package_id'              => null,
            'result_package_id'       => null,
            'package_level_id'        => null,
            'lot_id'                  => null,
            'partner_id'              => null,
            'source_location_id'      => Location::factory(),
            'destination_location_id' => Location::factory(),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'state'     => MoveState::DONE,
            'is_picked' => true,
        ]);
    }

    public function withLot(): static
    {
        return $this->state(fn (array $attributes) => [
            'lot_id'   => Lot::factory(),
            'lot_name' => fake()->words(2, true),
        ]);
    }

    public function withPackage(): static
    {
        return $this->state(fn (array $attributes) => [
            'package_id' => Package::factory(),
        ]);
    }

    public function withPartner(): static
    {
        return $this->state(fn (array $attributes) => [
            'partner_id' => Partner::query()->value('id') ?? Partner::factory(),
        ]);
    }
}
