<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleDowntime;

/**
 * Whether a vehicle is off the road, the one rule (Fleet plan B1, Logistics
 * WP-25). Dispatch (warn or block, K3) and the fleet figures both ask here,
 * so "off the road" cannot mean two things.
 *
 * Periods are half-open, [starts_at, ends_at): a vehicle back in service at
 * 12:00 is available at 12:00. An open period (ends_at null) lasts until it
 * is closed. Bookings join this rule in Fleet plan B2; trips are Logistics'
 * and are not read here (Fleet must not name a Logistics class).
 */
class VehicleAvailability
{
    public function isOffTheRoad(Vehicle $vehicle, ?CarbonInterface $at = null): bool
    {
        return $this->periodAt($vehicle, $at ?? now()) !== null;
    }

    /**
     * The off-the-road period covering a moment, if any.
     */
    public function periodAt(Vehicle $vehicle, CarbonInterface $at): ?VehicleDowntime
    {
        // Past the scopes, but held to the vehicle and its own company: the
        // caller (dispatch) may act from another active company, and a scoped
        // read would then say "on the road" for a vehicle in the workshop.
        return VehicleDowntime::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->where('starts_at', '<=', $at)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $at))
            ->latest('starts_at')
            ->first();
    }

    /**
     * The period still open (no end yet), if any.
     */
    public function openPeriod(Vehicle $vehicle): ?VehicleDowntime
    {
        return VehicleDowntime::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->whereNull('ends_at')
            ->first();
    }

    /**
     * Off-the-road time per vehicle inside [from, until), clipped to the
     * window and merged, so two overlapping periods are not counted twice.
     *
     * Company-scoped (CompanyScope): a vehicle of a company not active in
     * this session has no periods here.
     *
     * @param  array<int, int>  $vehicleIds
     * @return array<int, array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>>
     */
    public function intervals(array $vehicleIds, CarbonInterface $from, CarbonInterface $until): array
    {
        if ($vehicleIds === [] || $until->lessThanOrEqualTo($from)) {
            return [];
        }

        $from = CarbonImmutable::instance($from);
        $until = CarbonImmutable::instance($until);

        $rows = VehicleDowntime::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->where('starts_at', '<', $until)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $from))
            ->orderBy('starts_at')
            ->get(['vehicle_id', 'starts_at', 'ends_at']);

        $intervals = [];

        foreach ($rows as $row) {
            $start = CarbonImmutable::instance($row->starts_at)->max($from);
            $end = CarbonImmutable::instance($row->ends_at ?? $until)->min($until);

            if ($end->lessThanOrEqualTo($start)) {
                continue;
            }

            $id = (int) $row->vehicle_id;
            $last = isset($intervals[$id]) ? array_key_last($intervals[$id]) : null;

            // Sorted by start, so an overlap can only be with the last one.
            if ($last !== null && $start->lessThanOrEqualTo($intervals[$id][$last][1])) {
                $intervals[$id][$last][1] = $intervals[$id][$last][1]->max($end);
            } else {
                $intervals[$id][] = [$start, $end];
            }
        }

        return $intervals;
    }

    /**
     * @param  array<int, array{0: CarbonInterface, 1: CarbonInterface}>  $intervals
     */
    public static function seconds(array $intervals): int
    {
        $seconds = 0;

        foreach ($intervals as [$start, $end]) {
            $seconds += max(0, $end->getTimestamp() - $start->getTimestamp());
        }

        return $seconds;
    }
}
