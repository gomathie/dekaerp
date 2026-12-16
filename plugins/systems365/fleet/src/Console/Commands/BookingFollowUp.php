<?php

namespace Systems365\Fleet\Console\Commands;

use Illuminate\Console\Command;
use Systems365\Fleet\Services\VehicleBookingService;

/**
 * Fleet plan B5 (VB6): marks bookings never picked up as no-show, which frees
 * the vehicle, and tells people once about a vehicle not returned on time.
 * Every rule is in VehicleBookingService; this only runs it.
 */
class BookingFollowUp extends Command
{
    protected $signature = 'fleet:booking-follow-up';

    protected $description = 'Mark vehicle bookings not picked up as no-show and report late returns';

    public function handle(VehicleBookingService $service): int
    {
        $noShows = $service->markNoShows();
        $late = $service->reportLateReturns();

        $this->info("No-show: {$noShows}. Late returns reported: {$late}.");

        return self::SUCCESS;
    }
}
