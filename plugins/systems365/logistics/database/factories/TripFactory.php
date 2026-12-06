<?php

namespace Systems365\Logistics\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;
use Systems365\Support\Models\Company;

/**
 * @extends Factory<Trip>
 */
class TripFactory extends Factory
{
    protected $model = Trip::class;

    public function definition(): array
    {
        return [
            'state'            => TripState::PLANNED,
            'planned_start_at' => now()->addDay(),
            'planned_end_at'   => now()->addDay()->addHours(8),
            'company_id'       => fn () => Company::query()->value('id') ?? Company::factory(),
        ];
    }
}
