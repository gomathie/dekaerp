<?php

namespace Systems365\Logistics\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Filament\Clusters\Reporting\Pages\DeliveryPerformance;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;

/**
 * The fleet utilisation figures (WP-25), the only place their formulas live.
 * The report, the dashboard widget and the PDF all read them from here.
 *
 * For a period, one row per active vehicle plus a fleet total. The fleet
 * total is computed from the summed counts (hours, days, kg, km, shipments),
 * never as an average of the row percentages: a vehicle that was in the fleet
 * for one day must not weigh as much as one that was there all month.
 *
 * Company-scoped models only (Vehicle, Trip, Shipment, VehicleDowntime under
 * CompanyScope), never DB::table(): another company's vehicles and trips are
 * never counted.
 *
 * The figures and their sources:
 *  - availability: time not off the road ÷ time in the fleet (calendar time,
 *    off-the-road records). A vehicle is in the fleet from the day it was
 *    recorded; archived vehicles are not in it.
 *  - utilisation: days deployed ÷ days available (K1: deployed = at least one
 *    trip that day; available = not off the road the whole day).
 *  - load factor: carried ÷ offered, by weight and by volume from the totals,
 *    and the higher of the two (K2). A trip counts in a dimension only when
 *    the vehicle has that capacity and every shipment on it has the figure.
 *  - empty running: empty km ÷ all km. Without GPS, empty km is the odometer
 *    gap between a trip's end and the vehicle's next trip's start
 *    (repositioning with no cargo); return legs inside a trip are invisible,
 *    so the figure is an estimate. A trip without both odometer readings is
 *    "not measured", never 0 km, unless GPS gave its distance (T6,
 *    actual_distance_km, used only when the odometer readings are missing).
 *  - productive time: time on trips ÷ the working time of the available
 *    time (company working days and hours, K4). Moving versus standing still
 *    needs telematics, so this is trip time.
 *  - on time: the Delivery Performance rule, on time ÷ (on time + late),
 *    over shipments carried on the period's trips.
 *  - vehicle bookings (Fleet Fleet plan B6): a day with a booking that was
 *    picked up is deployed, like a trip day, and the booking's own distance
 *    (odometer in - out) is added to the km. Booking km is never empty
 *    running: it is taken out of the odometer gap between two trips. Booking
 *    time is not trip time, so productive time is unchanged.
 *
 * Trips are counted in the period they started (load, km, on time, trip
 * count); deployed days and trip time count the part of a trip inside the
 * period. Cancelled trips and trips that never started are not counted.
 */
class FleetKpis
{
    public function __construct(protected VehicleAvailability $availability) {}

    /**
     * @param  array<int, int>|null  $vehicleIds  null for every active vehicle
     * @return array{
     *     from: CarbonImmutable,
     *     until: CarbonImmutable,
     *     vehicles: array<int, array<string, mixed>>,
     *     fleet: array<string, mixed>
     * }
     */
    public function forPeriod(CarbonInterface $fromDate, CarbonInterface $untilDate, ?array $vehicleIds = null): array
    {
        $from = CarbonImmutable::instance($fromDate)->startOfDay();
        // The whole of the closing day, but never the future: a vehicle
        // cannot have been available, or idle, tomorrow.
        $until = CarbonImmutable::instance($untilDate)->addDay()->startOfDay()->min(CarbonImmutable::now());

        $vehicles = Vehicle::query()
            ->where('is_active', true)
            ->when($vehicleIds !== null, fn ($query) => $query->whereIn('id', $vehicleIds))
            ->get(['id', 'company_id', 'registration_no', 'name', 'capacity_kg', 'capacity_m3', 'created_at']);

        $rows = [];
        $fleet = $this->emptyCounts();
        $fleetShipments = [];

        if ($vehicles->isEmpty() || $until->lessThanOrEqualTo($from)) {
            return ['from' => $from, 'until' => $until, 'vehicles' => [], 'fleet' => $this->derive($fleet)];
        }

        $ids = $vehicles->modelKeys();
        $offRoad = $this->availability->intervals($ids, $from, $until);
        $trips = $this->trips($ids, $from, $until)->groupBy('vehicle_id');
        $previous = $this->previousTrips($ids, $from)->keyBy('vehicle_id');
        $bookings = $this->bookings($ids, $from, $until, $previous)->groupBy('vehicle_id');
        $settings = [];

        foreach ($vehicles as $vehicle) {
            $settings[$vehicle->company_id] ??= CompanySetting::forCompany((int) $vehicle->company_id);

            [$counts, $shipmentOutcomes] = $this->vehicleCounts(
                $vehicle,
                $from,
                $until,
                $offRoad[$vehicle->getKey()] ?? [],
                $trips->get($vehicle->getKey(), collect()),
                $previous->get($vehicle->getKey()),
                $settings[$vehicle->company_id],
                $bookings->get($vehicle->getKey(), collect()),
            );

            $rows[$vehicle->getKey()] = $this->derive($counts);

            foreach ($counts as $key => $value) {
                $fleet[$key] += $value;
            }

            $fleetShipments += $shipmentOutcomes;
        }

        // A shipment carried by two vehicles (two legs) is one delivery for
        // the fleet: count it once, not once per vehicle.
        $fleet['on_time'] = count(array_filter($fleetShipments, fn (string $outcome): bool => $outcome === 'on-time'));
        $fleet['late'] = count(array_filter($fleetShipments, fn (string $outcome): bool => $outcome === 'late'));

        return ['from' => $from, 'until' => $until, 'vehicles' => $rows, 'fleet' => $this->derive($fleet)];
    }

    /**
     * The figures from counts. Shared by a vehicle row and the fleet total,
     * so both are worked out the same way. Null means "not measured".
     *
     * @param  array<string, int|float>  $counts
     * @return array<string, mixed>
     */
    public function derive(array $counts): array
    {
        $available = $counts['in_fleet_seconds'] - $counts['off_road_seconds'];

        $loadFactors = array_filter([
            $counts['weight_offered'] > 0 ? $counts['weight_carried'] / $counts['weight_offered'] : null,
            $counts['volume_offered'] > 0 ? $counts['volume_carried'] / $counts['volume_offered'] : null,
        ], fn ($value): bool => $value !== null);

        $km = $counts['loaded_km'] + $counts['empty_km'] + $counts['booking_km'];
        $scored = $counts['on_time'] + $counts['late'];

        return $counts + [
            'availability'    => $counts['in_fleet_seconds'] > 0 ? $this->percent($available / $counts['in_fleet_seconds']) : null,
            'utilisation'     => $counts['available_days'] > 0 ? $this->percent($counts['deployed_days'] / $counts['available_days']) : null,
            'load_factor'     => $loadFactors === [] ? null : $this->percent(max($loadFactors)),
            'empty_running'   => $km > 0 ? $this->percent($counts['empty_km'] / $km) : null,
            'productive_time' => $counts['working_seconds'] > 0 ? $this->percent($counts['trip_seconds'] / $counts['working_seconds']) : null,
            'on_time_rate'    => $scored > 0 ? $this->percent($counts['on_time'] / $scored) : null,
            'km'              => $counts['measured_trips'] > 0 || $counts['empty_km'] > 0 || $counts['booking_km'] > 0 ? round($km, 1) : null,
        ];
    }

    /**
     * @return array<string, int|float>
     */
    protected function emptyCounts(): array
    {
        return [
            'in_fleet_seconds'     => 0,
            'off_road_seconds'     => 0,
            'available_days'       => 0,
            'deployed_days'        => 0,
            'weight_carried'       => 0.0,
            'weight_offered'       => 0.0,
            'volume_carried'       => 0.0,
            'volume_offered'       => 0.0,
            'loaded_km'            => 0.0,
            'empty_km'             => 0.0,
            'measured_trips'       => 0,
            'unmeasured_trips'     => 0,
            'trip_seconds'         => 0,
            'working_seconds'      => 0,
            'on_time'              => 0,
            'late'                 => 0,
            'trips'                => 0,
            'booking_km'           => 0.0,
            'bookings'             => 0,
        ];
    }

    /**
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $offRoad
     * @param  Collection<int, Trip>  $trips
     * @param  Collection<int, VehicleBooking>  $bookings  picked-up bookings, also those between the previous trip and the period
     * @return array{0: array<string, int|float>, 1: array<int, string>}
     */
    protected function vehicleCounts(
        Vehicle $vehicle,
        CarbonImmutable $from,
        CarbonImmutable $until,
        array $offRoad,
        Collection $trips,
        ?Trip $previous,
        CompanySetting $setting,
        ?Collection $bookings = null,
    ): array {
        $bookings ??= collect();
        $counts = $this->emptyCounts();
        $outcomes = [];

        // In the fleet from the day it was recorded, not before.
        $start = $vehicle->created_at ? $from->max(CarbonImmutable::instance($vehicle->created_at)->startOfDay()) : $from;

        if ($until->lessThanOrEqualTo($start)) {
            return [$counts, $outcomes];
        }

        $offRoad = $this->clip($offRoad, $start, $until);

        $counts['in_fleet_seconds'] = $until->getTimestamp() - $start->getTimestamp();
        $counts['off_road_seconds'] = VehicleAvailability::seconds($offRoad);

        // Productive time is measured against working time, not the clock:
        // 6 days x 10 hours by default (K4), per the vehicle's company.
        $workingShare = (max(1, min(7, (int) $setting->working_days_per_week)) * max(0.0, min(24.0, (float) $setting->working_hours_per_day)))
            / (7 * 24);
        $counts['working_seconds'] = (int) round(($counts['in_fleet_seconds'] - $counts['off_road_seconds']) * $workingShare);

        $deployedDays = [];
        $previousTrip = $previous;

        foreach ($trips->sortBy('actual_start_at') as $trip) {
            $tripStart = CarbonImmutable::instance($trip->actual_start_at);
            // A running trip runs until now; a completed one with no end
            // recorded is not stretched to now (that would invent hours).
            $tripEnd = match (true) {
                $trip->actual_end_at !== null         => CarbonImmutable::instance($trip->actual_end_at),
                $trip->state === TripState::COMPLETED => $tripStart,
                default                               => CarbonImmutable::now(),
            };

            // Time and days: the part of the trip inside the period.
            $inStart = $tripStart->max($start);
            $inEnd = $tripEnd->min($until);

            if ($inEnd->greaterThan($inStart)) {
                $counts['trip_seconds'] += $inEnd->getTimestamp() - $inStart->getTimestamp();

                for ($day = $inStart->startOfDay(); $day->lessThan($inEnd); $day = $day->addDay()) {
                    $deployedDays[$day->toDateString()] = true;
                }
            } elseif ($inStart->equalTo($inEnd) && $tripStart->greaterThanOrEqualTo($start) && $tripStart->lessThan($until)) {
                // A trip started and ended at the same moment still used the day.
                $deployedDays[$inStart->toDateString()] = true;
            }

            // Everything else: trips that started in the period, once.
            if ($tripStart->lessThan($start)) {
                $previousTrip = $trip;

                continue;
            }

            $counts['trips']++;

            $this->countLoad($counts, $vehicle, $trip);
            $this->countDistance($counts, $trip, $previousTrip, $bookings);

            foreach ($trip->shipments as $shipment) {
                $outcome = DeliveryPerformance::outcome($shipment);

                if (in_array($outcome, ['on-time', 'late'], true)) {
                    $outcomes[$shipment->getKey()] = $outcome;
                }
            }

            $previousTrip = $trip;
        }

        $this->countBookings($counts, $deployedDays, $bookings, $start, $until);

        $counts['on_time'] = count(array_filter($outcomes, fn (string $outcome): bool => $outcome === 'on-time'));
        $counts['late'] = count(array_filter($outcomes, fn (string $outcome): bool => $outcome === 'late'));
        $counts['deployed_days'] = count($deployedDays);
        $counts['available_days'] = $this->availableDays($start, $until, $offRoad, $deployedDays);

        return [$counts, $outcomes];
    }

    /**
     * K2: by weight and by volume, kept apart so the fleet total can be the
     * higher of the two totals rather than an average of per-trip ratios.
     *
     * @param  array<string, int|float>  $counts
     */
    protected function countLoad(array &$counts, Vehicle $vehicle, Trip $trip): void
    {
        foreach (['weight' => ['capacity_kg', 'total_weight_kg'], 'volume' => ['capacity_m3', 'total_volume_m3']] as $dimension => [$capacityColumn, $loadColumn]) {
            $capacity = (float) $vehicle->{$capacityColumn};

            if ($capacity <= 0) {
                continue;
            }

            // A shipment with no figure for this dimension (0 is the column
            // default, so it means "not entered") leaves the trip unmeasured
            // in it, rather than counted as carrying nothing.
            if ($trip->shipments->contains(fn (Shipment $shipment): bool => (float) $shipment->{$loadColumn} <= 0)) {
                continue;
            }

            $counts[$dimension.'_carried'] += (float) $trip->shipments->sum(fn (Shipment $shipment): float => (float) $shipment->{$loadColumn});
            $counts[$dimension.'_offered'] += $capacity;
        }
    }

    /**
     * Loaded km from the trip's own odometer readings; empty km from the gap
     * since the vehicle's previous trip ended. Missing or contradictory
     * readings are "not measured", never 0 km.
     *
     * @param  array<string, int|float>  $counts
     */
    protected function countDistance(array &$counts, Trip $trip, ?Trip $previous, ?Collection $bookings = null): void
    {
        $start = $trip->odometer_start;
        $end = $trip->odometer_end;

        if ($start !== null && $end !== null && (float) $end >= (float) $start) {
            $counts['loaded_km'] += (float) $end - (float) $start;
            $counts['measured_trips']++;
        } elseif ($trip->actual_distance_km !== null) {
            // Fleet plan T6 (D18): no odometer readings, but the GPS platform
            // gave the distance driven. Odometer readings still win: they are
            // what the driver signed for.
            $counts['loaded_km'] += (float) $trip->actual_distance_km;
            $counts['measured_trips']++;
        } else {
            $counts['unmeasured_trips']++;
        }

        if ($previous?->odometer_end !== null && $start !== null && (float) $start >= (float) $previous->odometer_end) {
            $gap = (float) $start - (float) $previous->odometer_end;

            // B6: a booking driven inside the gap is the car in use, not an
            // empty run between deliveries. Only a booking whose readings sit
            // wholly inside the gap is taken out, so a wrong reading cannot
            // take out more than the gap.
            $booked = ($bookings ?? collect())
                ->filter(fn (VehicleBooking $booking): bool => $this->bookingDistance($booking) !== null
                    && (float) $booking->odometer_out >= (float) $previous->odometer_end
                    && (float) $booking->odometer_in <= (float) $start)
                ->sum(fn (VehicleBooking $booking): float => (float) $this->bookingDistance($booking));

            $counts['empty_km'] += max(0.0, $gap - $booked);
        }
    }

    /**
     * Days a picked-up booking used the car are deployed (the part inside the
     * period); a booking picked up in the period adds its distance once.
     * A booking still out runs until now; one returned with no time recorded
     * is not stretched.
     *
     * @param  array<string, int|float>  $counts
     * @param  array<string, bool>  $deployedDays
     * @param  Collection<int, VehicleBooking>  $bookings
     */
    protected function countBookings(array &$counts, array &$deployedDays, Collection $bookings, CarbonImmutable $start, CarbonImmutable $until): void
    {
        foreach ($bookings as $booking) {
            $outAt = CarbonImmutable::instance($booking->checked_out_at);
            $inAt = match (true) {
                $booking->checked_in_at !== null         => CarbonImmutable::instance($booking->checked_in_at),
                $booking->state === BookingState::IN_USE => CarbonImmutable::now(),
                default                                  => $outAt,
            };

            $inStart = $outAt->max($start);
            $inEnd = $inAt->min($until);

            if ($inEnd->greaterThan($inStart)) {
                for ($day = $inStart->startOfDay(); $day->lessThan($inEnd); $day = $day->addDay()) {
                    $deployedDays[$day->toDateString()] = true;
                }
            } elseif ($inStart->equalTo($inEnd) && $outAt->greaterThanOrEqualTo($start) && $outAt->lessThan($until)) {
                $deployedDays[$inStart->toDateString()] = true;
            }

            if ($outAt->lessThan($start) || $outAt->greaterThanOrEqualTo($until)) {
                continue;
            }

            $counts['bookings']++;
            $counts['booking_km'] += (float) ($this->bookingDistance($booking) ?? 0.0);
        }
    }

    /**
     * Odometer in - out, or null when either reading is missing (the return
     * is refused below the pick-up, so a negative distance is a bad record).
     */
    protected function bookingDistance(VehicleBooking $booking): ?float
    {
        if ($booking->odometer_out === null || $booking->odometer_in === null || (float) $booking->odometer_in < (float) $booking->odometer_out) {
            return null;
        }

        return (float) $booking->odometer_in - (float) $booking->odometer_out;
    }

    /**
     * K1: a day is available unless the vehicle was off the road for all of
     * it. A day with a trip is always available, so utilisation never passes
     * 100% because two records disagree.
     *
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $offRoad
     * @param  array<string, bool>  $deployedDays
     */
    protected function availableDays(CarbonImmutable $start, CarbonImmutable $until, array $offRoad, array $deployedDays): int
    {
        $available = 0;

        for ($day = $start->startOfDay(); $day->lessThan($until); $day = $day->addDay()) {
            $dayStart = $day->max($start);
            $dayEnd = $day->addDay()->min($until);

            if (isset($deployedDays[$day->toDateString()])) {
                $available++;

                continue;
            }

            $covered = false;

            foreach ($offRoad as [$offStart, $offEnd]) {
                if ($offStart->lessThanOrEqualTo($dayStart) && $offEnd->greaterThanOrEqualTo($dayEnd)) {
                    $covered = true;

                    break;
                }
            }

            if (! $covered) {
                $available++;
            }
        }

        return $available;
    }

    /**
     * Started trips of these vehicles that overlap the period, with their
     * shipments. Company-scoped.
     *
     * @param  array<int, int>  $vehicleIds
     * @return Collection<int, Trip>
     */
    protected function trips(array $vehicleIds, CarbonImmutable $from, CarbonImmutable $until): Collection
    {
        return Trip::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->where('state', '!=', TripState::CANCELLED)
            ->whereNotNull('actual_start_at')
            ->where('actual_start_at', '<', $until)
            ->where(fn ($query) => $query->whereNull('actual_end_at')->orWhere('actual_end_at', '>=', $from))
            ->with(['shipments' => fn ($query) => $query->select([
                'logistics_shipments.id',
                'logistics_shipments.state',
                'logistics_shipments.total_weight_kg',
                'logistics_shipments.total_volume_m3',
                'logistics_shipments.expected_delivery_at',
                'logistics_shipments.actual_delivery_at',
            ])])
            ->get(['id', 'vehicle_id', 'state', 'actual_start_at', 'actual_end_at', 'odometer_start', 'odometer_end', 'actual_distance_km']);
    }

    /**
     * Picked-up bookings of these vehicles that overlap the period, plus
     * those since the earliest previous trip (for the empty-km gap).
     * Company-scoped (VehicleBooking uses BelongsToCompany).
     *
     * @param  array<int, int>  $vehicleIds
     * @param  Collection<int, Trip>  $previous
     * @return Collection<int, VehicleBooking>
     */
    protected function bookings(array $vehicleIds, CarbonImmutable $from, CarbonImmutable $until, Collection $previous): Collection
    {
        $since = $previous->min('actual_start_at');
        $since = $since === null ? $from : CarbonImmutable::instance($since)->min($from);

        return VehicleBooking::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->whereIn('state', [BookingState::IN_USE, BookingState::RETURNED])
            ->whereNotNull('checked_out_at')
            ->where('checked_out_at', '<', $until)
            ->where(fn ($query) => $query->whereNull('checked_in_at')->orWhere('checked_in_at', '>=', $since))
            ->get(['id', 'vehicle_id', 'state', 'checked_out_at', 'checked_in_at', 'odometer_out', 'odometer_in']);
    }

    /**
     * Each vehicle's last trip that started before the period, for the empty
     * km of the period's first trip. Company-scoped.
     *
     * @param  array<int, int>  $vehicleIds
     * @return Collection<int, Trip>
     */
    protected function previousTrips(array $vehicleIds, CarbonImmutable $from): Collection
    {
        return Trip::query()
            ->whereIn('vehicle_id', $vehicleIds)
            ->where('state', '!=', TripState::CANCELLED)
            ->where('actual_start_at', function ($query) use ($from) {
                $query->from('logistics_trips as earlier')
                    ->selectRaw('max(earlier.actual_start_at)')
                    ->whereColumn('earlier.vehicle_id', 'logistics_trips.vehicle_id')
                    ->whereColumn('earlier.company_id', 'logistics_trips.company_id')
                    ->whereNull('earlier.deleted_at')
                    ->where('earlier.state', '!=', TripState::CANCELLED->value)
                    ->where('earlier.actual_start_at', '<', $from);
            })
            ->orderBy('id')
            ->get(['id', 'vehicle_id', 'actual_start_at', 'odometer_end']);
    }

    /**
     * @param  array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>  $intervals
     * @return array<int, array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    protected function clip(array $intervals, CarbonImmutable $start, CarbonImmutable $until): array
    {
        $clipped = [];

        foreach ($intervals as [$intervalStart, $intervalEnd]) {
            $intervalStart = $intervalStart->max($start);
            $intervalEnd = $intervalEnd->min($until);

            if ($intervalEnd->greaterThan($intervalStart)) {
                $clipped[] = [$intervalStart, $intervalEnd];
            }
        }

        return $clipped;
    }

    protected function percent(float $ratio): float
    {
        return round($ratio * 100, 1);
    }
}
