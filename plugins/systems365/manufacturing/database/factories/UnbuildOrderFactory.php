<?php

namespace Systems365\Manufacturing\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Manufacturing\Enums\UnbuildOrderState;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\UnbuildOrder;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<UnbuildOrder>
 */
class UnbuildOrderFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = UnbuildOrder::class;

    public function definition(): array
    {
        return [
            'name'                    => strtoupper(fake()->bothify('UB-######')),
            'state'                   => UnbuildOrderState::DRAFT,
            'quantity'                => fake()->randomFloat(4, 1, 10),
            'product_id'              => Product::query()->value('id') ?? Product::factory(),
            'uom_id'                  => UOM::query()->value('id') ?? UOM::factory(),
            'bill_of_material_id'     => BillOfMaterial::factory(),
            'manufacturing_order_id'  => null,
            'lot_id'                  => Lot::query()->value('id'),
            'location_id'             => Location::query()->value('id') ?? Location::factory(),
            'destination_location_id' => Location::query()->value('id') ?? Location::factory(),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }
}
