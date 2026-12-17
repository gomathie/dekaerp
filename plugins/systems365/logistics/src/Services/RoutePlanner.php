<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\StopState;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * The only place a trip's stop order, stop locks and planned distance change
 * (WP-18, G5, D18).
 *
 * Two rules hold for every order this writes, by hand or by the map service:
 * a locked stop keeps its place, and a shipment is never delivered before it
 * is picked up. Like DispatchService it authorises itself, because the
 * super-admin Gate::before skips policies and a Livewire call can be forged.
 *
 * Stops are read scope-free by the trip's own key and company: a dispatcher
 * looking at another active company must still see every stop of the trip
 * they are ordering, or a hidden stop would keep a stale sequence.
 */
class RoutePlanner
{
    /**
     * A trip whose route can still change. A completed or cancelled trip is
     * history; its order and distance are what happened.
     */
    public const OPEN_STATES = [
        TripState::PLANNED,
        TripState::ASSIGNED,
        TripState::DISPATCHED,
        TripState::IN_PROGRESS,
    ];

    /**
     * The trip's stops in route order.
     *
     * @return Collection<int, Stop>
     */
    public function stops(Trip $trip): Collection
    {
        return Stop::withoutGlobalScopes()
            ->where('trip_id', $trip->getKey())
            ->where('company_id', $trip->company_id)
            ->with(['shipment' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('sequence')
            ->orderBy('id')
            ->get();
    }

    /**
     * Swap a stop with the one before (-1) or after (+1) it.
     */
    public function move(Stop $stop, int $direction): void
    {
        $trip = $this->tripOf($stop);

        $this->guard($trip);

        DB::transaction(function () use ($trip, $stop, $direction): void {
            // One reorder at a time per trip: two dispatchers pressing at once
            // would otherwise both renumber from the same old order.
            Trip::withoutGlobalScopes()->whereKey($trip->getKey())->lockForUpdate()->first();

            $ordered = $this->stops($trip)->values();

            $index = $ordered->search(fn (Stop $candidate): bool => $candidate->is($stop));
            $target = $index === false ? null : $index + ($direction < 0 ? -1 : 1);

            if ($index === false || $target < 0 || $target >= $ordered->count()) {
                throw RoutingRefused::because('no-neighbour');
            }

            foreach ([$ordered[$index], $ordered[$target]] as $candidate) {
                if ($candidate->is_locked) {
                    throw RoutingRefused::because('stop-locked');
                }

                if ($candidate->state !== StopState::PENDING) {
                    throw RoutingRefused::because('stop-visited');
                }
            }

            $swapped = $ordered->all();
            [$swapped[$index], $swapped[$target]] = [$swapped[$target], $swapped[$index]];
            $swapped = collect($swapped);

            if (! $this->precedenceHolds($swapped)) {
                throw RoutingRefused::because('delivery-before-pickup');
            }

            $this->renumber($swapped);
        });
    }

    public function setLocked(Stop $stop, bool $locked): void
    {
        $this->guard($this->tripOf($stop));

        $stop->forceFill(['is_locked' => $locked])->save();
    }

    /**
     * Kilometres from the previous stop, typed by hand (D18 source 1), and
     * the stop's position for the map service. The trip's planned distance
     * becomes the sum of its legs.
     */
    public function setLeg(Stop $stop, ?float $distanceKm, ?float $latitude, ?float $longitude): void
    {
        $trip = $this->tripOf($stop);

        $this->guard($trip);

        if ($distanceKm !== null && $distanceKm < 0) {
            throw RoutingRefused::because('negative-distance');
        }

        if (($latitude === null) !== ($longitude === null)
            || ($latitude !== null && (abs($latitude) > 90 || abs($longitude) > 180))) {
            throw RoutingRefused::because('bad-coordinates');
        }

        DB::transaction(function () use ($trip, $stop, $distanceKm, $latitude, $longitude): void {
            $stop->forceFill([
                'distance_km' => $distanceKm,
                'latitude'    => $latitude,
                'longitude'   => $longitude,
            ])->save();

            $legs = $this->stops($trip)->pluck('distance_km')->filter(fn ($value): bool => $value !== null);

            $trip->forceFill([
                'planned_distance_km' => $legs->isEmpty() ? null : round($legs->sum(fn ($value): float => (float) $value), 2),
                'routing_source'      => RoutingSource::MANUAL->value,
            ])->save();
        });
    }

    /**
     * Ask the company's map service for each leg's distance and time, and
     * with $optimise for the stop order first. ETAs are written from the
     * trip's planned start when it has one.
     */
    public function plan(Trip $trip, bool $optimise = false): Trip
    {
        $this->guard($trip);

        $source = RoutingSettings::sourceFor((int) $trip->company_id);

        if ($source === RoutingSource::MANUAL) {
            throw RoutingRefused::because('manual-cannot-plan');
        }

        $provider = RoutingSettings::providerFor((int) $trip->company_id);

        return DB::transaction(function () use ($trip, $optimise, $provider, $source): Trip {
            Trip::withoutGlobalScopes()->whereKey($trip->getKey())->lockForUpdate()->first();

            $ordered = $this->stops($trip)->values();

            if ($ordered->count() < 2) {
                throw RoutingRefused::because('too-few-stops');
            }

            $missing = $ordered->filter(fn (Stop $stop): bool => $stop->latitude === null || $stop->longitude === null);

            if ($missing->isNotEmpty()) {
                throw RoutingRefused::because('missing-coordinates', [
                    'stops' => $missing->map(fn (Stop $stop): string => $this->label($stop))->join(', '),
                ]);
            }

            if ($optimise) {
                $ordered = $this->optimisedOrder($ordered, (array) $provider->durations($this->points($ordered)));
                $this->renumber($ordered);
            }

            $legs = (array) $provider->legs($this->points($ordered));

            $clock = $trip->planned_start_at?->copy();
            $distance = 0.0;
            $minutes = 0.0;

            foreach ($ordered as $index => $stop) {
                $leg = $index === 0 ? null : ($legs[$index - 1] ?? null);

                if ($leg !== null) {
                    $distance += $leg['distance_km'];
                    $minutes += $leg['duration_minutes'];
                    $clock = $clock?->copy()->addSeconds((int) round($leg['duration_minutes'] * 60));
                }

                $stop->forceFill(array_filter([
                    'distance_km'        => $leg['distance_km'] ?? null,
                    // An ETA only from a known start; without one the
                    // shipment's own promised times stay.
                    'planned_arrival_at' => $clock,
                ], fn ($value): bool => $value !== null))->save();
            }

            $trip->forceFill([
                'planned_distance_km'      => round($distance, 2),
                'planned_duration_minutes' => (int) round($minutes),
                'routing_source'           => $source->value,
            ])->save();

            return $trip;
        });
    }

    /**
     * A shipment's delivery never comes before its own pickup on the trip.
     *
     * @param  Collection<int, Stop>  $ordered
     */
    public function precedenceHolds(Collection $ordered): bool
    {
        $pickedUp = [];

        foreach ($ordered->values() as $stop) {
            if ($stop->type === StopType::PICKUP) {
                $pickedUp[$stop->shipment_id] = true;

                continue;
            }

            if ($stop->type === StopType::DELIVERY
                && ! isset($pickedUp[$stop->shipment_id])
                && $ordered->contains(fn (Stop $other): bool => $other->type === StopType::PICKUP && $other->shipment_id === $stop->shipment_id)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Nearest next stop by travel time, keeping locked and visited stops in
     * their places and pickups before deliveries. A simple rule a dispatcher
     * can predict, and good enough for a day's run of a few dozen stops.
     *
     * @param  Collection<int, Stop>  $ordered
     * @param  list<list<float|null>>  $durations
     * @return Collection<int, Stop>
     */
    protected function optimisedOrder(Collection $ordered, array $durations): Collection
    {
        $fixed = fn (Stop $stop): bool => $stop->is_locked || $stop->state !== StopState::PENDING;

        $placedIds = [];
        $result = [];
        $previous = null;

        foreach ($ordered as $position => $current) {
            if ($fixed($current)) {
                $choice = $position;
            } else {
                $choice = null;
                $best = INF;

                foreach ($ordered as $candidateIndex => $candidate) {
                    if ($fixed($candidate) || isset($placedIds[$candidate->getKey()]) || ! $this->mayComeNext($candidate, $ordered, $placedIds)) {
                        continue;
                    }

                    $cost = $previous === null ? $candidateIndex : ($durations[$previous][$candidateIndex] ?? null);
                    $cost = $cost === null ? INF - 1 : (float) $cost;

                    if ($choice === null || $cost < $best) {
                        $choice = $candidateIndex;
                        $best = $cost;
                    }
                }

                if ($choice === null) {
                    throw RoutingRefused::because('locked-order-impossible');
                }
            }

            $placedIds[$ordered[$choice]->getKey()] = true;
            $result[] = $ordered[$choice];
            $previous = $choice;
        }

        $result = collect($result);

        if (! $this->precedenceHolds($result)) {
            throw RoutingRefused::because('locked-order-impossible');
        }

        return $result;
    }

    /**
     * @param  Collection<int, Stop>  $ordered
     * @param  array<int, bool>  $placedIds
     */
    protected function mayComeNext(Stop $candidate, Collection $ordered, array $placedIds): bool
    {
        if ($candidate->type !== StopType::DELIVERY) {
            return true;
        }

        $pickup = $ordered->first(fn (Stop $other): bool => $other->type === StopType::PICKUP && $other->shipment_id === $candidate->shipment_id);

        return $pickup === null || isset($placedIds[$pickup->getKey()]);
    }

    /**
     * @param  Collection<int, Stop>  $ordered
     * @return list<array{0: float, 1: float}>
     */
    protected function points(Collection $ordered): array
    {
        return $ordered->map(fn (Stop $stop): array => [(float) $stop->latitude, (float) $stop->longitude])->values()->all();
    }

    /**
     * @param  Collection<int, Stop>  $ordered
     */
    protected function renumber(Collection $ordered): void
    {
        foreach ($ordered->values() as $index => $stop) {
            if ((int) $stop->sequence !== $index + 1) {
                $stop->forceFill(['sequence' => $index + 1])->save();
            }
        }
    }

    protected function label(Stop $stop): string
    {
        return trim(($stop->shipment?->name ?? '#'.$stop->shipment_id).' '.$stop->type?->getLabel());
    }

    protected function tripOf(Stop $stop): Trip
    {
        $trip = $stop->trip_id
            ? Trip::withoutGlobalScopes()->whereNull('deleted_at')->whereKey($stop->trip_id)->first()
            : null;

        if (! $trip || (int) $trip->company_id !== (int) $stop->company_id) {
            throw RoutingRefused::because('not-on-trip');
        }

        return $trip;
    }

    protected function guard(Trip $trip): void
    {
        LogisticsAccess::ensureEnabled((int) $trip->company_id);

        if (Auth::check()) {
            Gate::authorize('update', $trip);
        }

        if (! in_array($trip->state, self::OPEN_STATES, true)) {
            throw RoutingRefused::because('trip-closed');
        }
    }
}
