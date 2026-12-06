<?php

namespace Systems365\Logistics\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Logistics\Enums\StopState;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Stop;

/**
 * @extends Factory<Stop>
 */
class StopFactory extends Factory
{
    protected $model = Stop::class;

    public function definition(): array
    {
        return [
            'sequence'           => 1,
            'type'               => StopType::DELIVERY,
            'state'              => StopState::PENDING,
            'contact_name'       => fake()->name(),
            'contact_phone'      => fake()->phoneNumber(),
            'planned_arrival_at' => now()->addDays(2),
            'shipment_id'        => fn () => Shipment::factory(),
        ];
    }

    public function pickup(): static
    {
        return $this->state(['type' => StopType::PICKUP, 'sequence' => 0]);
    }
}
