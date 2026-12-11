<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Enums\DowntimeReason;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleDowntime;

/**
 * No company_id here: the row takes its vehicle's (InheritsParentCompany).
 *
 * @extends Factory<VehicleDowntime>
 */
class VehicleDowntimeFactory extends Factory
{
    protected $model = VehicleDowntime::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'starts_at'  => now()->subDays(2),
            'ends_at'    => now()->subDay(),
            'reason'     => DowntimeReason::REPAIR,
        ];
    }

    public function open(): static
    {
        return $this->state(['ends_at' => null]);
    }
}
