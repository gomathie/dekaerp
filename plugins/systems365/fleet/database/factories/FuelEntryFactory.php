<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;

/**
 * No company_id here: the entry takes its vehicle's. Real entries go
 * through VehicleLogService; this is for tests and demo data.
 *
 * @extends Factory<FuelEntry>
 */
class FuelEntryFactory extends Factory
{
    protected $model = FuelEntry::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'filled_at'  => now()->subDay(),
            'fuel_type'  => FuelType::DIESEL,
            'litres'     => 50,
            'amount'     => 400,
            'odometer'   => null,
        ];
    }
}
