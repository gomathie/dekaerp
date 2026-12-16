<?php

namespace Systems365\Logistics\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\TelematicsFleetSync;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Services\CompanyWrites;

/**
 * Fills a completed trip's actual km from the GPS platform (Fleet plan T6,
 * D18). Queued after the trip is completed: the platform is a slow outside
 * call and must never hold up the dispatcher.
 *
 * Logistics reads Fleet, never the other way round (F0). The trip and its
 * vehicle are read past the scopes by key (the job has no user), and the
 * vehicle's own company's GPS account answers. Written once, by a
 * conditional query, so a second delivery of the job changes nothing; the
 * read-only rule is asked first, as for every query-only write (CR-10).
 */
class FillTripDistance implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public const BACK_OFF_SECONDS = 900;

    public function __construct(public int $tripId) {}

    public function handle(TelematicsFleetSync $telematics): void
    {
        $trip = Trip::withoutGlobalScopes()->whereNull('deleted_at')->find($this->tripId);

        if (! $trip || $trip->state !== TripState::COMPLETED || $trip->actual_distance_km !== null
            || ! $trip->vehicle_id || ! $trip->actual_start_at || ! $trip->actual_end_at
            || ! LogisticsAccess::enabledFor((int) $trip->company_id)) {
            return;
        }

        $vehicle = Vehicle::withoutGlobalScopes()
            ->where('company_id', $trip->company_id)
            ->find($trip->vehicle_id);

        if (! $vehicle) {
            return;
        }

        try {
            $km = $telematics->distance($vehicle, $trip->actual_start_at, $trip->actual_end_at);
        } catch (TelematicsException) {
            // "Too frequent": ask again later, never at once.
            if ($this->job) {
                $this->release(self::BACK_OFF_SECONDS);
            }

            return;
        }

        if ($km === null) {
            return;
        }

        try {
            CompanyWrites::assertAllowed((int) $trip->company_id);
        } catch (ValidationException) {
            Log::info('logistics.trip-distance.skipped-read-only', ['company_id' => $trip->company_id, 'trip_id' => $trip->getKey()]);

            return;
        }

        Trip::withoutGlobalScopes()
            ->whereKey($trip->getKey())
            ->whereNull('actual_distance_km')
            ->update(['actual_distance_km' => round($km, 1)]);
    }
}
