<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleAssignment;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Services\CompanyContext;

/**
 * The only writer of the driver history (Logistics plan §6b O4): who drove
 * which vehicle when, and who is planned to. History is recorded, never
 * inferred from GPS.
 *
 * By hand (vehicle page): assign() refuses a second person on the road;
 * the current one is ended first. A trip (Logistics' DispatchService) uses
 * startTrip()/endTrip(): the trip's driver takes over the vehicle when the
 * trip starts, ending whoever had it, because refusing there would strand a
 * delivery over a record-keeping detail.
 */
class AssignmentLog
{
    public function assign(Vehicle $vehicle, Driver $driver, ?CarbonInterface $at = null): VehicleAssignment
    {
        $this->guard($vehicle);

        return DB::transaction(function () use ($vehicle, $driver, $at): VehicleAssignment {
            $this->lock($vehicle);

            $open = $this->openFor($vehicle);

            if ($open) {
                throw ValidationException::withMessages(['driver_id' => __('fleet::records.errors.assignment-open', [
                    'driver' => $open->driver?->name ?? '#'.$open->driver_id,
                ])]);
            }

            return VehicleAssignment::create([
                'vehicle_id' => $vehicle->getKey(),
                'driver_id'  => $driver->getKey(),
                'started_at' => $this->moment($at, 'started_at'),
            ]);
        });
    }

    /**
     * A future driver. It sits beside the open row and never becomes it on
     * its own: start() makes it the person on the road.
     */
    public function plan(Vehicle $vehicle, Driver $driver, CarbonInterface $from): VehicleAssignment
    {
        $this->guard($vehicle);

        return VehicleAssignment::create([
            'vehicle_id' => $vehicle->getKey(),
            'driver_id'  => $driver->getKey(),
            'started_at' => $from,
            'is_planned' => true,
        ]);
    }

    /**
     * A planned driver takes the vehicle now.
     */
    public function start(VehicleAssignment $planned): VehicleAssignment
    {
        $vehicle = Vehicle::withoutGlobalScopes()->findOrFail($planned->vehicle_id);

        $this->guard($vehicle);

        return DB::transaction(function () use ($vehicle, $planned): VehicleAssignment {
            $this->lock($vehicle);

            $open = $this->openFor($vehicle);

            if ($open) {
                throw ValidationException::withMessages(['driver_id' => __('fleet::records.errors.assignment-open', [
                    'driver' => $open->driver?->name ?? '#'.$open->driver_id,
                ])]);
            }

            $planned->forceFill(['is_planned' => false, 'started_at' => now()])->save();

            return $planned;
        });
    }

    public function end(VehicleAssignment $assignment, ?CarbonInterface $at = null): VehicleAssignment
    {
        $vehicle = Vehicle::withoutGlobalScopes()->findOrFail($assignment->vehicle_id);

        $this->guard($vehicle);

        $endedAt = $this->moment($at, 'ended_at');

        if ($assignment->ended_at !== null) {
            return $assignment;
        }

        if ($endedAt->lessThan($assignment->started_at) && ! $assignment->is_planned) {
            throw ValidationException::withMessages(['ended_at' => __('fleet::records.errors.assignment-ends-before-start')]);
        }

        // A planned row that never started is closed at its own start, so it
        // reads as cancelled rather than as a period someone drove.
        $assignment->forceFill(['ended_at' => $endedAt->max($assignment->started_at)])->save();

        return $assignment;
    }

    /**
     * The trip's driver is on the road with the trip's vehicle (called by
     * Logistics when a trip starts). Not a permission check: starting the
     * trip was authorised by its own dispatch permission.
     */
    public function startTrip(Vehicle $vehicle, Driver $driver, int $tripId, CarbonInterface $at): VehicleAssignment
    {
        $this->lock($vehicle);

        $open = $this->openFor($vehicle);

        if ($open && (int) $open->driver_id === (int) $driver->getKey()) {
            return $open;
        }

        if ($open) {
            $open->forceFill(['ended_at' => $at->max($open->started_at)])->save();
        }

        return VehicleAssignment::create([
            'vehicle_id' => $vehicle->getKey(),
            'driver_id'  => $driver->getKey(),
            'started_at' => $at,
            'trip_id'    => $tripId,
        ]);
    }

    /**
     * Ends the row the trip opened (called by Logistics when it completes).
     * A row someone opened by hand is left alone.
     */
    public function endTrip(Vehicle $vehicle, int $tripId, CarbonInterface $at): void
    {
        $open = $this->openFor($vehicle);

        if ($open && (int) $open->trip_id === $tripId) {
            $open->forceFill(['ended_at' => $at->max($open->started_at)])->save();
        }
    }

    /**
     * The person on the road now. Past the scopes, held to the vehicle's own
     * company: the caller may act from another active company.
     */
    public function openFor(Vehicle $vehicle): ?VehicleAssignment
    {
        return VehicleAssignment::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->where('company_id', $vehicle->company_id)
            ->open()
            ->first();
    }

    protected function guard(Vehicle $vehicle): void
    {
        FleetAccess::ensureEnabled((int) $vehicle->company_id);

        if (! Auth::check()) {
            return;
        }

        Gate::authorize('update', $vehicle);

        // Membership, not only the role: a global role is true for every
        // company id, and Gate::before lets a super admin skip the policy.
        if (! app(CompanyContext::class)->mayWriteTo($vehicle->company_id)) {
            throw ValidationException::withMessages(['driver_id' => __('fleet::records.errors.other-company')]);
        }
    }

    protected function lock(Vehicle $vehicle): void
    {
        Vehicle::withoutGlobalScopes()->whereKey($vehicle->getKey())->lockForUpdate()->first();
    }

    protected function moment(?CarbonInterface $at, string $field): CarbonInterface
    {
        $at ??= now();

        if ($at->isFuture()) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.assignment-future')]);
        }

        return $at;
    }
}
