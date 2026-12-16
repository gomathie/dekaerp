<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Models\Vehicle;

/**
 * No company_id here: the entry takes its vehicle's. Real entries go
 * through VehicleLogService; this is for tests and demo data.
 *
 * @extends Factory<ServiceEntry>
 */
class ServiceEntryFactory extends Factory
{
    protected $model = ServiceEntry::class;

    public function definition(): array
    {
        return [
            'vehicle_id'  => Vehicle::factory(),
            'serviced_at' => now()->subDay()->toDateString(),
            'description' => 'Oil change',
            'amount'      => 250,
            'odometer'    => null,
        ];
    }
}
