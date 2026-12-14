<?php

use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * Fleet plan B2: a vehicle on a planned or running trip is not free to book.
 * Logistics tells Fleet through VehicleAvailability::busyWhen('trip'); Fleet
 * never reads trips itself. A done or cancelled trip frees the vehicle.
 */
beforeEach(function () {
    LogisticsHelper::install();
});

it('treats a vehicle on a planned trip as busy for a booking, and frees it when the trip is cancelled', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    $trip = Trip::factory()->create([
        'company_id'       => $company->id,
        'vehicle_id'       => $vehicle->id,
        'state'            => TripState::PLANNED,
        'planned_start_at' => now()->modify('+1 day 08:00'),
        'planned_end_at'   => now()->modify('+1 day 16:00'),
    ]);

    $availability = app(VehicleAvailability::class);

    expect($availability->clashFor($vehicle, now()->modify('+1 day 10:00'), now()->modify('+1 day 11:00')))->toBe('trip')
        // Touching ends are free.
        ->and($availability->clashFor($vehicle, now()->modify('+1 day 16:00'), now()->modify('+1 day 18:00')))->toBeNull();

    $trip->forceFill(['state' => TripState::CANCELLED])->saveQuietly();

    expect($availability->clashFor($vehicle, now()->modify('+1 day 10:00'), now()->modify('+1 day 11:00')))->toBeNull();
});

it('does not hold a vehicle for a trip of a company whose Logistics is switched off', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    Trip::factory()->create([
        'company_id'       => $company->id,
        'vehicle_id'       => $vehicle->id,
        'state'            => TripState::PLANNED,
        'planned_start_at' => now()->modify('+1 day 08:00'),
        'planned_end_at'   => now()->modify('+1 day 16:00'),
    ]);

    LogisticsHelper::disable($company);

    expect(app(VehicleAvailability::class)->clashFor($vehicle, now()->modify('+1 day 10:00'), now()->modify('+1 day 11:00')))->toBeNull();
});
