<?php

namespace Systems365\Logistics\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Services\AssignmentLog;
use Systems365\Fleet\Services\DocumentChecker;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Logistics\Enums\CapacityCheck;
use Systems365\Logistics\Enums\DocumentCheck;
use Systems365\Logistics\Enums\OffRoadCheck;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\StopState;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\InvalidTripTransition;
use Systems365\Logistics\Exceptions\TripNotDispatchable;
use Systems365\Logistics\Jobs\FillTripDistance;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * The only place a trip's state changes, and the only place shipments are put
 * onto a trip.
 *
 * Every method is atomic, authorises server-side, and refuses to move a trip
 * that has no vehicle or driver, an archived vehicle or driver, or a driver
 * whose licence has expired (and, when the company blocks it, a vehicle off
 * the road: WP-25, K3). Capacity is different: when the company sets
 * capacity_check to "warn" an overrun is reported and the dispatch still
 * proceeds (D5). Blocking on capacity would strand real deliveries over an
 * estimate, so it is deliberately advisory.
 *
 * Authorisation is repeated here rather than left to the Filament actions,
 * because the super-admin Gate::before bypass skips policies and because the
 * dispatch board and future telematics callers reach this service directly.
 */
class DispatchService
{
    public function __construct(protected ShipmentWorkflow $workflow) {}

    /**
     * Put confirmed shipments on a trip, schedule their stops, and move each to
     * AwaitingPickup.
     *
     * @param  array<int, Shipment>|Collection<int, Shipment>  $shipments
     * @return array<int, string> capacity and off-the-road warnings; empty
     *                            when there is nothing to warn about
     */
    public function assign(Trip $trip, array|Collection $shipments, array $context = []): array
    {
        LogisticsAccess::ensureEnabled((int) $trip->company_id);

        $this->authorize('update', $trip);

        $shipments = collect($shipments);

        foreach ($shipments as $shipment) {
            if (! $shipment->state instanceof ShipmentState || $shipment->state !== ShipmentState::CONFIRMED) {
                throw TripNotDispatchable::shipmentNotConfirmed((string) $shipment->name);
            }
        }

        return DB::transaction(function () use ($trip, $shipments, $context): array {
            $sequence = (int) $trip->stops()->max('sequence');

            // WP-17 (O7): the loading order is the order shipments are put on
            // the trip, continuing after those already loaded. Read past the
            // scopes so a shipment hidden from this session still counts.
            $loading = (int) DB::table('logistics_trip_shipments')
                ->where('trip_id', $trip->getKey())
                ->max('loading_sequence');

            foreach ($shipments as $index => $shipment) {
                $trip->shipments()->syncWithoutDetaching([
                    $shipment->getKey() => ['leg_sequence' => $index + 1, 'loading_sequence' => ++$loading],
                ]);

                // The stop takes the shipment's company, never the session's.
                // A dispatcher working across companies would otherwise stamp
                // their own on another company's stop.
                $this->createStop($trip, $shipment, StopType::PICKUP, ++$sequence, $shipment->planned_pickup_at);
                $this->createStop($trip, $shipment, StopType::DELIVERY, ++$sequence, $shipment->expected_delivery_at);

                $this->workflow->transition($shipment, ShipmentState::AWAITING_PICKUP, $context + [
                    'ability' => 'assign',
                    'trip_id' => $trip->getKey(),
                ]);
            }

            if ($trip->state === TripState::PLANNED && $trip->vehicle_id && $trip->driver_id) {
                $this->transition($trip, TripState::ASSIGNED);
            }

            return $this->warnings($trip->refresh());
        });
    }

    public function dispatch(Trip $trip): Trip
    {
        return $this->move($trip, TripState::DISPATCHED, 'dispatch', requireCrew: true);
    }

    /**
     * Starting a trip also puts its driver on the vehicle in Fleet's
     * assignment history (O4), in the same transaction: the history must not
     * say someone else drove while the trip was on the road.
     *
     * $at is when the driver pressed start on the phone (already checked by
     * PhoneTime); null means now, as before.
     */
    public function start(Trip $trip, ?CarbonInterface $at = null): Trip
    {
        return $this->move($trip, TripState::IN_PROGRESS, 'dispatch', requireCrew: true, stamp: 'actual_start_at', at: $at, after: function (Trip $trip): void {
            if ($trip->vehicle && $trip->driver) {
                app(AssignmentLog::class)->startTrip($trip->vehicle, $trip->driver, (int) $trip->getKey(), $trip->actual_start_at ?? now());
            }
        });
    }

    /**
     * Completing a trip closes the assignment row the trip opened, and only
     * that one: a driver assigned by hand stays on the vehicle (O4).
     */
    public function complete(Trip $trip, ?CarbonInterface $at = null): Trip
    {
        $trip = $this->move($trip, TripState::COMPLETED, 'complete', requireCrew: false, stamp: 'actual_end_at', at: $at, after: function (Trip $trip): void {
            if ($trip->vehicle) {
                app(AssignmentLog::class)->endTrip($trip->vehicle, (int) $trip->getKey(), $trip->actual_end_at ?? now());
            }
        });

        // Fleet plan T6 (D18): the GPS platform's km for the trip, fetched
        // in the background once the completion is committed.
        FillTripDistance::dispatch((int) $trip->getKey())->afterCommit();

        return $trip;
    }

    /**
     * Weight and volume against the vehicle's capacity, as advisory warnings.
     *
     * @return array<int, string>
     */
    public function capacityWarnings(Trip $trip): array
    {
        $setting = CompanySetting::forCompany((int) $trip->company_id);

        if (($setting->capacity_check ?? CapacityCheck::WARN) === CapacityCheck::OFF) {
            return [];
        }

        $vehicle = $trip->vehicle;

        if (! $vehicle) {
            return [];
        }

        $warnings = [];

        $weight = (float) $trip->shipments()->sum('total_weight_kg');
        $volume = (float) $trip->shipments()->sum('total_volume_m3');

        // WP-22 (G9): a hitched trailer carries load too, so its capacity is
        // added. A capacity left empty on either means "not measured", and
        // the check is skipped rather than comparing against a part.
        $trailer = $trip->trailer;
        $capacityKg = $this->combinedCapacity($vehicle->capacity_kg, $trailer?->capacity_kg, $trailer !== null);
        $capacityM3 = $this->combinedCapacity($vehicle->capacity_m3, $trailer?->capacity_m3, $trailer !== null);

        if ($capacityKg && $weight > $capacityKg) {
            $warnings[] = __('logistics::dispatch.capacity.weight', [
                'load'     => number_format($weight, 2),
                'capacity' => number_format($capacityKg, 2),
            ]);
        }

        if ($capacityM3 && $volume > $capacityM3) {
            $warnings[] = __('logistics::dispatch.capacity.volume', [
                'load'     => number_format($volume, 2),
                'capacity' => number_format($capacityM3, 2),
            ]);
        }

        return $warnings;
    }

    protected function combinedCapacity(mixed $vehicle, mixed $trailer, bool $hasTrailer): ?float
    {
        if (! $vehicle || ($hasTrailer && ! $trailer)) {
            return null;
        }

        return (float) $vehicle + ($hasTrailer ? (float) $trailer : 0.0);
    }

    /**
     * Everything dispatch warns about without refusing: capacity (D5), a
     * vehicle off the road while the company only warns about it (K3), and
     * vehicle or driver papers expiring or expired (WP-14, D17).
     *
     * @return array<int, string>
     */
    public function warnings(Trip $trip): array
    {
        return [...$this->capacityWarnings($trip), ...$this->offTheRoadWarnings($trip), ...$this->documentWarnings($trip)];
    }

    /**
     * Expiring papers always warn. Expired ones warn only while the company
     * warns (the default); when it blocks, assertDispatchable() refuses
     * instead, and a warning as well would read as "you may" (WP-14, D17).
     *
     * @return array<int, string>
     */
    public function documentWarnings(Trip $trip): array
    {
        $block = $this->documentCheck($trip) === DocumentCheck::BLOCK;

        return collect(app(DocumentChecker::class)->issues($trip->vehicle, $trip->driver, $this->departure($trip)))
            ->reject(fn (array $issue): bool => $block && $issue['state'] === DocumentChecker::EXPIRED)
            ->pluck('message')
            ->values()
            ->all();
    }

    /**
     * A warning when the trip's vehicle is off the road when it is due to
     * leave (WP-25, K3). Empty when the company blocks instead: then
     * assertDispatchable() refuses, and warning as well would say "you may".
     *
     * @return array<int, string>
     */
    public function offTheRoadWarnings(Trip $trip): array
    {
        $vehicle = $trip->vehicle;

        if (! $vehicle || $this->offRoadCheck($trip) === OffRoadCheck::BLOCK) {
            return [];
        }

        $period = app(VehicleAvailability::class)->periodAt($vehicle, $this->departure($trip));

        if (! $period) {
            return [];
        }

        return [__('logistics::dispatch.off-the-road', [
            'vehicle' => $vehicle->registration_no ?? $vehicle->name ?? '#'.$vehicle->getKey(),
            'reason'  => $period->reason?->getLabel() ?? '',
        ])];
    }

    /**
     * The refusals that stop a trip leaving. Capacity is not among them; a
     * vehicle off the road is, when the company chose to block (K3).
     */
    public function assertDispatchable(Trip $trip): void
    {
        $vehicle = $trip->vehicle;
        $driver = $trip->driver;

        if (! $vehicle) {
            throw TripNotDispatchable::noVehicle();
        }

        if (! $driver) {
            throw TripNotDispatchable::noDriver();
        }

        if (! $vehicle->is_active) {
            throw TripNotDispatchable::inactiveVehicle($vehicle);
        }

        if (! $driver->is_active) {
            throw TripNotDispatchable::inactiveDriver($driver);
        }

        if ($driver->isLicenseExpired()) {
            throw TripNotDispatchable::expiredLicense($driver);
        }

        $this->assertTrailerFits($trip);

        // Only when the company chose to block (K3); by default this is a
        // warning, so a workshop record cannot strand a delivery on its own.
        // Checked at the moment the trip leaves, i.e. now.
        if ($this->offRoadCheck($trip) === OffRoadCheck::BLOCK
            && app(VehicleAvailability::class)->isOffTheRoad($vehicle, now())) {
            throw TripNotDispatchable::vehicleOffTheRoad($vehicle);
        }

        // Expired insurance, roadworthiness, permit, licence or medical:
        // refused only when the company chose to block (D17). Warn is the
        // default because a missing upload should not strand a delivery the
        // papers for which are in the cab. Checked now, when the trip leaves.
        if ($this->documentCheck($trip) === DocumentCheck::BLOCK) {
            $expired = app(DocumentChecker::class)->expired($vehicle, $driver, now());

            if ($expired !== []) {
                throw TripNotDispatchable::expiredDocument($expired[0]['message']);
            }
        }
    }

    protected function documentCheck(Trip $trip): DocumentCheck
    {
        return CompanySetting::forCompany((int) $trip->company_id)->document_check ?? DocumentCheck::WARN;
    }

    /**
     * WP-22 (G9): the vehicle must be a powered vehicle and the trailer, if
     * any, a trailer of the trip's own company that is still in service. A
     * trailer has no engine or driver, so it never leaves as the vehicle;
     * and another company's trailer would put its capacity on our trip.
     * Read past the scopes by key, so a dispatcher in another active
     * company sees the same answer.
     */
    public function assertTrailerFits(Trip $trip): void
    {
        if ($trip->vehicle && $this->isTrailer($trip->vehicle)) {
            throw TripNotDispatchable::vehicleIsTrailer($trip->vehicle);
        }

        if (! $trip->trailer_id) {
            return;
        }

        $trailer = Vehicle::withoutGlobalScopes()->whereKey($trip->trailer_id)->first();

        if (! $trailer || (int) $trailer->company_id !== (int) $trip->company_id || ! $this->isTrailer($trailer)) {
            throw TripNotDispatchable::notATrailer();
        }

        if (! $trailer->is_active || $trailer->trashed()) {
            throw TripNotDispatchable::inactiveVehicle($trailer);
        }
    }

    protected function isTrailer(Vehicle $vehicle): bool
    {
        return $vehicle->vehicle_type_id
            && (bool) VehicleType::withoutGlobalScopes()->whereKey($vehicle->vehicle_type_id)->value('is_trailer');
    }

    protected function offRoadCheck(Trip $trip): OffRoadCheck
    {
        return CompanySetting::forCompany((int) $trip->company_id)->off_road_check ?? OffRoadCheck::WARN;
    }

    /**
     * When the vehicle is needed: the planned start of a trip not yet gone,
     * else now.
     */
    protected function departure(Trip $trip): CarbonInterface
    {
        $notYetGone = in_array($trip->state, [TripState::PLANNED, TripState::ASSIGNED], true);

        return $notYetGone && $trip->planned_start_at?->isFuture()
            ? $trip->planned_start_at
            : now();
    }

    /**
     * @param  (callable(Trip): void)|null  $after  runs inside the transaction, after the state is saved
     */
    protected function move(Trip $trip, TripState $to, string $ability, bool $requireCrew, ?string $stamp = null, ?callable $after = null, ?CarbonInterface $at = null): Trip
    {
        LogisticsAccess::ensureEnabled((int) $trip->company_id);

        $this->authorize($ability, $trip);

        if ($requireCrew) {
            $this->assertDispatchable($trip);
        }

        return DB::transaction(function () use ($trip, $to, $stamp, $after, $at): Trip {
            $this->transition($trip, $to, $stamp, $at);

            if ($after) {
                $after($trip);
            }

            return $trip;
        });
    }

    protected function transition(Trip $trip, TripState $to, ?string $stamp = null, ?CarbonInterface $at = null): void
    {
        $from = $trip->state;

        if (! $from->canTransitionTo($to)) {
            throw InvalidTripTransition::between($from, $to);
        }

        $trip->state = $to;

        if ($stamp) {
            $trip->{$stamp} ??= $at ?? now();
        }

        $trip->save();
    }

    protected function createStop(Trip $trip, Shipment $shipment, StopType $type, int $sequence, $plannedAt): Stop
    {
        return Stop::create([
            'trip_id'            => $trip->getKey(),
            'shipment_id'        => $shipment->getKey(),
            'company_id'         => $shipment->company_id,
            'type'               => $type,
            'state'              => StopState::PENDING,
            'sequence'           => $sequence,
            'planned_arrival_at' => $plannedAt,
        ]);
    }

    protected function authorize(string $ability, Trip $trip): void
    {
        if (! Auth::check()) {
            return;
        }

        Gate::authorize($ability, $trip);
    }
}
