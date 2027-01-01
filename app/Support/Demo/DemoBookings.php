<?php

namespace App\Support\Demo;

use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Support\FleetAccess;

/**
 * Vehicle bookings in every state - returned (one with damage), picked
 * up, approved, requested - all through VehicleBookingService, on the
 * demo vehicles 1 to 4 (the fleet section books the last two, and the
 * logistics trip holds vehicle 0).
 *
 * Why the returned ones start today: the service refuses a booking that
 * starts in the past and a pick-up more than an hour before the start.
 * Rather than bypass either guard, those bookings start 30 minutes from
 * now, are picked up at once (inside the hour) and returned at once.
 */
class DemoBookings
{
    public const MARK = 'Demo trip:';

    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('fleet') || ! FleetAccess::enabledFor($companyId)) {
            return 'skipped: Fleet is not available for this company.';
        }

        if (VehicleBooking::withoutGlobalScopes()->where('company_id', $companyId)->where('reason', 'like', self::MARK.'%')->exists()) {
            return 'skipped: demo bookings already there.';
        }

        $vehicles = [];

        foreach (array_slice($demo->profile()->vehicles(), 0, 5) as [$registration]) {
            $vehicle = Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->where('registration_no', $registration)->whereNull('deleted_at')->first();

            if (! $vehicle) {
                return 'skipped: no demo vehicles yet: run the "fleet" section first.';
            }

            if (! $vehicle->is_bookable || ! $vehicle->is_active) {
                $vehicle->forceFill(['is_bookable' => true, 'is_active' => true])->save();
            }

            $vehicles[] = $vehicle;
        }

        // Nana Agyeman drives the logistics trip for the next two days, so the
        // service refuses him here ("already driving for part of this time").
        $drivers = Driver::withoutGlobalScopes()->where('company_id', $companyId)->where('is_active', true)->whereNull('deleted_at')
            ->where('name', '!=', 'Nana Agyeman')->orderBy('id')->get()->values();
        $service = app(VehicleBookingService::class);
        $user = $demo->user();
        $soon = now()->addMinutes(30)->startOfMinute();

        // [vehicle, start, hours, purpose, reason, destination, driver index, outcome]
        // Never vehicle 0 in the next two days: the logistics section puts it
        // on a trip from an hour from now, and the service refuses the clash
        // ("GR 2451-21 is on a trip for part of this time").
        $plans = [
            [3, $soon, 4, BookingPurpose::CLIENT_VISIT, 'deliver samples to Accra Fresh Mart', 'Osu, Accra', 0, 'returned'],
            [1, $soon, 5, BookingPurpose::CLIENT_VISIT, 'collect empty crates in Tema', 'Tema Community 1', 1, 'damaged'],
            [2, $soon, 6, BookingPurpose::BANK, 'cash deposit and supplier payment', 'Ridge, Accra', 2, 'picked_up'],
            [3, now()->addDays(3)->setTime(8, 0), 6, BookingPurpose::CLIENT_VISIT, 'sales visit to Cape Coast', 'Cape Coast', 0, 'approved'],
            [4, now()->addDays(4)->setTime(10, 0), 3, BookingPurpose::AIRPORT, 'pick up the auditors', 'Kotoka Airport', null, 'requested'],
        ];

        $counts = [];

        foreach ($plans as [$index, $start, $hours, $purpose, $reason, $destination, $driverIndex, $outcome]) {
            $vehicle = $vehicles[$index];
            $booking = $service->request($user, [
                'vehicle_id' => $vehicle->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours($hours),
                'purpose'    => $purpose, 'reason' => self::MARK.' '.$reason, 'destination' => $destination, 'passengers' => 2, 'needs_driver' => true,
            ]);

            if ($outcome !== 'requested' && $booking->state === BookingState::REQUESTED) {
                $booking = $service->approve($booking, $demo->approverFor($booking), null, null, $driverIndex !== null ? $drivers->get($driverIndex)?->id : null);
            }

            if (in_array($outcome, ['returned', 'damaged', 'picked_up'], true)) {
                $odometer = (float) (FuelEntry::withoutGlobalScopes()->where('vehicle_id', $vehicle->id)->max('odometer') ?? 0) + 120;
                $odometer = max($odometer, (float) (VehicleBooking::withoutGlobalScopes()->where('vehicle_id', $vehicle->id)->max('odometer_in') ?? 0));
                $booking = $service->checkOut($booking, $user, ['odometer' => $odometer, 'fuel' => 80]);

                if ($outcome !== 'picked_up') {
                    $booking = $service->checkIn($booking, $user, [
                        'odometer' => $odometer + 64,
                        'fuel'     => 55,
                        'damage'   => $outcome === 'damaged',
                        'note'     => $outcome === 'damaged' ? 'Left wing mirror cracked while reversing at the depot.' : null,
                    ]);
                }
            }

            $counts[$outcome] = ($counts[$outcome] ?? 0) + 1;
        }

        return count($plans).' bookings: '.collect($counts)->map(fn (int $count, string $state): string => "{$count} {$state}")->implode(', ').'.';
    }
}
