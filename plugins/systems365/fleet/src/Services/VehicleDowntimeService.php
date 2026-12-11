<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\DowntimeReason;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleDowntime;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Services\CompanyContext;

/**
 * The only writer of off-the-road periods (WP-25): "Off the road" opens one,
 * "Back in service" closes it.
 *
 * Checks are repeated here rather than left to the vehicle page: the
 * super-admin Gate::before skips policies, and a Livewire call can name an
 * action directly.
 */
class VehicleDowntimeService
{
    public function __construct(protected VehicleAvailability $availability) {}

    /**
     * @param  array{starts_at?: mixed, reason?: mixed, notes?: ?string}  $data
     */
    public function takeOffTheRoad(Vehicle $vehicle, array $data): VehicleDowntime
    {
        $this->guard($vehicle);

        $startsAt = $this->moment($data['starts_at'] ?? null);
        $reason = $data['reason'] ?? null;
        $reason = $reason instanceof DowntimeReason ? $reason : DowntimeReason::tryFrom((string) $reason);

        if (! $reason) {
            throw ValidationException::withMessages(['reason' => __('fleet::exceptions.downtime-reason-required')]);
        }

        // A future start would read as "off the road" today in some checks
        // and not others; planned maintenance is a booking (Fleet plan B2).
        if ($startsAt->isFuture()) {
            throw ValidationException::withMessages(['starts_at' => __('fleet::exceptions.downtime-starts-in-future')]);
        }

        return DB::transaction(function () use ($vehicle, $startsAt, $reason, $data): VehicleDowntime {
            $this->lock($vehicle);

            // One open period per vehicle: a double click must not open two
            // (the partial unique index is the database backstop).
            if ($this->availability->openPeriod($vehicle)) {
                throw ValidationException::withMessages(['starts_at' => __('fleet::exceptions.downtime-already-open')]);
            }

            // A back-dated start inside an earlier period would count the
            // same hours off the road twice.
            $overlaps = VehicleDowntime::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->getKey())
                ->where('company_id', $vehicle->company_id)
                ->where('ends_at', '>', $startsAt)
                ->exists();

            if ($overlaps) {
                throw ValidationException::withMessages(['starts_at' => __('fleet::exceptions.downtime-overlaps')]);
            }

            return VehicleDowntime::create([
                'vehicle_id' => $vehicle->getKey(),
                'starts_at'  => $startsAt,
                'reason'     => $reason,
                'notes'      => filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
            ]);
        });
    }

    /**
     * @param  array{ends_at?: mixed}  $data
     */
    public function backInService(Vehicle $vehicle, array $data = []): VehicleDowntime
    {
        $this->guard($vehicle);

        $endsAt = $this->moment($data['ends_at'] ?? null);

        if ($endsAt->isFuture()) {
            throw ValidationException::withMessages(['ends_at' => __('fleet::exceptions.downtime-ends-in-future')]);
        }

        return DB::transaction(function () use ($vehicle, $endsAt): VehicleDowntime {
            $this->lock($vehicle);

            $open = $this->availability->openPeriod($vehicle);

            if (! $open) {
                throw ValidationException::withMessages(['ends_at' => __('fleet::exceptions.downtime-not-open')]);
            }

            // An end before the start would count negative time off the road.
            if ($endsAt->lessThan($open->starts_at)) {
                throw ValidationException::withMessages(['ends_at' => __('fleet::exceptions.downtime-ends-before-start', [
                    'start' => $open->starts_at->toDayDateTimeString(),
                ])]);
            }

            $open->forceFill([
                'ends_at'     => $endsAt,
                'ended_by_id' => Auth::id(),
            ])->save();

            return $open;
        });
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
            throw ValidationException::withMessages(['starts_at' => __('fleet::exceptions.downtime-other-company')]);
        }
    }

    protected function lock(Vehicle $vehicle): void
    {
        Vehicle::withoutGlobalScopes()->whereKey($vehicle->getKey())->lockForUpdate()->first();
    }

    protected function moment(mixed $value): CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        return filled($value) ? Carbon::parse($value) : now();
    }
}
