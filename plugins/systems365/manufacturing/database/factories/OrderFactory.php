<?php

namespace Systems365\Manufacturing\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Manufacturing\Enums\BillOfMaterialConsumption;
use Systems365\Manufacturing\Enums\ManufacturingOrderPriority;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\Order;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\UOM;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'reference'               => strtoupper(fake()->bothify('MO-######')),
            'priority'                => ManufacturingOrderPriority::NORMAL,
            'origin'                  => fake()->optional()->sentence(3),
            'state'                   => ManufacturingOrderState::DRAFT,
            'reservation_state'       => null,
            'consumption'             => BillOfMaterialConsumption::WARNING,
            'quantity'                => fake()->randomFloat(4, 1, 50),
            'quantity_producing'      => 0,
            'deadline_at'             => fake()->optional()->dateTimeBetween('now', '+1 month'),
            'started_at'              => fake()->dateTimeBetween('-1 week', 'now'),
            'finished_at'             => null,
            'production_location_id'  => null,
            'procurement_group_id'    => null,
            'product_id'              => Product::query()->value('id') ?? Product::factory(),
            'uom_id'                  => UOM::query()->value('id') ?? UOM::factory(),
            'producing_lot_id'        => Lot::query()->value('id'),
            'operation_type_id'       => OperationType::query()->value('id') ?? OperationType::factory(),
            'source_location_id'      => Location::query()->value('id') ?? Location::factory(),
            'destination_location_id' => Location::query()->value('id') ?? Location::factory(),
            'final_location_id'       => null,
            'bill_of_material_id'     => BillOfMaterial::factory(),
            'assigned_user_id'        => User::query()->value('id'),
            'order_point_id'          => OrderPoint::query()->value('id'),
            'creator_id'              => User::query()->value('id') ?? User::factory(),
        ];
    }
}
