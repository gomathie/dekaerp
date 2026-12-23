<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleDowntime;

/**
 * Whether a vehicle is off the road, the one rule (Fleet plan B1, Logistics
 * WP-25). Dispatch (warn or block, K3) and the fleet figures both ask here,
 * so "off the road" cannot mean two things.
 *
 * Periods are half-open, [starts_at, ends_at): a vehicle back in service at
 * 12:00 is available at 12:00. An open period (ends_at null) lasts until it
 * is closed. Bookings joined this rule in Fleet plan B2 (clashFor()). Trips
 * are Logistics' and Fleet must not name a Logistics class, so Logistics adds
 * its own check through busyWhen().
 */
class VehicleAvailability
{
    public const CLASH_BOOKING = 'booking';

    public const CLASH_OFF_THE_ROAD = 'off-the-road';

    /**
     * Checks other plugins add (Logistics: planned and running trips), keyed
     * so a provider booted twice registers once.
     *
     * @var array<string, Closure(Vehicle, CarbonInterface, CarbonInterface): bool>
     */
    protected static array $busyChecks = [];

    /**
     * @param  Closure(Vehicle, CarbonInterface, CarbonInterface): bool  $check
     */
    public static function busyWhen(string $key, Closure $check): void
    {
        static::$busyChecks[$key] = $check;
    }

    /**
     * Why a vehicle cannot be used in [from, until), or null when it is free:
     * an approved or running booking, an off-the-road period, or a check
     * another plugin added (its key, e.g. "trip"). Half-open, so a booking
     * ending at 12:00 and one starting at 12:00 do not clash.
     *
     * Read past the scopes but held to the vehicle's own company: the caller
     * may act from another active company.
     */
    public function clashFor(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until, ?int $ignoreBookingId = null): ?string
    {
        $booked = VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->when($ignoreBookingId, fn ($query, $id) => $query->whereKeyNot($id))
            ->holdingBetween($from, $until)
            ->exists();

        if ($booked) {
            return self::CLASH_BOOKING;
        }

        $offTheRoad = VehicleDowntime::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->where('starts_at', '<', $until)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $from))
            ->exists();

        if ($offTheRoad) {
            return self::CLASH_OFF_THE_ROAD;
        }

        foreach (static::$busyChecks as $key => $check) {
            if ($check($vehicle, $from, $until)) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Other plugins' record of a vehicle being used, finished work included
     * (Logistics: any trip that was not cancelled). busyWhen() answers "may it
     * be booked", which leaves finished trips out; VB12 asks "was its use
     * accounted for", and a completed trip accounts for the drive.
     *
     * @var array<string, Closure(Vehicle, CarbonInterface, CarbonInterface): bool>
     */
    protected static array $usedChecks = [];

    /**
     * @param  Closure(Vehicle, CarbonInterface, CarbonInterface): bool  $check
     */
    public static function usedWhen(string $key, Closure $check): void
    {
        static::$usedChecks[$key] = $check;
    }

    /**
     * Whether a booking or another plugin's work (a trip) covers any part of
     * [from, until) for this vehicle (VB12: GPS movement with no booking or
     * trip is a warning). A booking counts while it is approved or out for
     * its planned period, and while it was actually picked up. Read past the
     * scopes, held to the vehicle's own company: the positions job has no
     * user and no active company.
     */
    public function isAccountedFor(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): bool
    {
        $booked = VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->where(fn ($query) => $query
                ->where(fn ($planned) => $planned->holdingBetween($from, $until))
                ->orWhere(fn ($used) => $used
                    ->whereNotNull('checked_out_at')
                    ->where('checked_out_at', '<', $until)
                    ->where(fn ($back) => $back->whereNull('checked_in_at')->orWhere('checked_in_at', '>', $from))))
            ->exists();

        if ($booked) {
            return true;
        }

        foreach ([...array_values(static::$busyChecks), ...array_values(static::$usedChecks)] as $check) {
            if ($check($vehicle, $from, $until)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks other plugins add for a driver's time (Logistics: planned and
     * running trips naming that driver), keyed like busyWhen().
     *
     * @var array<string, Closure(Driver, CarbonInterface, CarbonInterface): bool>
     */
    protected static array $driverBusyChecks = [];

    /**
     * @param  Closure(Driver, CarbonInterface, CarbonInterface): bool  $check
     */
    public static function driverBusyWhen(string $key, Closure $check): void
    {
        static::$driverBusyChecks[$key] = $check;
    }

    /**
     * Why a driver cannot be sent in [from, until), or null when free: an
     * approved or running booking already naming them, or another plugin's
     * work (key, e.g. "trip"). The one rule for driver clashes, so a driver
     * is never sent on two jobs at once. Half-open like clashFor(); read past
     * the scopes, held to the driver's own company.
     */
    public function driverClashFor(Driver $driver, CarbonInterface $from, CarbonInterface $until, ?int $ignoreBookingId = null): ?string
    {
        $booked = VehicleBooking::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('driver_id', $driver->getKey())
            ->where('company_id', $driver->company_id)
            ->when($ignoreBookingId, fn ($query, $id) => $query->whereKeyNot($id))
            ->holdingBetween($from, $until)
            ->exists();

        if ($booked) {
            return self::CLASH_BOOKING;
        }

        foreach (static::$driverBusyChecks as $key => $check) {
            if ($check($driver, $from, $until)) {
                return $key;
            }
        }

        return null;
    }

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
