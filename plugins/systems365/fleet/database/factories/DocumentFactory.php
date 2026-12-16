<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;

/**
 * No company_id here: the paper takes its vehicle's or driver's.
 *
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'type'       => DocumentType::INSURANCE,
            'number'     => strtoupper(fake()->bothify('POL-#####')),
            'issued_at'  => now()->subYear()->toDateString(),
            'expires_at' => now()->addYear()->toDateString(),
        ];
    }

    public function forDriver(?Driver $driver = null): static
    {
        return $this->state([
            'vehicle_id' => null,
            'driver_id'  => $driver?->getKey() ?? Driver::factory(),
            'type'       => DocumentType::LICENCE,
        ]);
    }
}
