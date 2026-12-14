<?php

namespace Systems365\Fleet\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Security\Models\User;

/**
 * For tests that need a booking already in a state. Real bookings are made
 * only by VehicleBookingService. Give company_id and requester_id explicitly.
 *
 * @extends Factory<VehicleBooking>
 */
class VehicleBookingFactory extends Factory
{
    protected $model = VehicleBooking::class;

    public function definition(): array
    {
        return [
            'vehicle_id'   => Vehicle::factory(),
            'requester_id' => User::factory(),
            'starts_at'    => now()->addDay()->setTime(9, 0),
            'ends_at'      => now()->addDay()->setTime(12, 0),
            'purpose'      => BookingPurpose::CLIENT_VISIT,
            'reason'       => 'Visit a customer',
            'state'        => BookingState::REQUESTED,
        ];
    }

    public function approved(): static
    {
        return $this->state(['state' => BookingState::APPROVED, 'decided_at' => now()]);
    }
}
