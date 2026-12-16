<?php

namespace Systems365\Logistics\Routing;

/**
 * A source of road distance and travel time between stops (WP-18, D18).
 *
 * Points are [latitude, longitude] pairs. A provider that cannot answer
 * (manual entry has nothing to compute) returns null, and the caller keeps
 * what was typed by hand. A provider that fails throws RoutingUnavailable.
 */
interface RoutingProvider
{
    /**
     * Distance and time of each leg, visiting the points in the order given.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<array{distance_km: float, duration_minutes: float}>|null one fewer than the points
     */
    public function legs(array $points): ?array;

    /**
     * Travel time in seconds from every point to every other, for ordering.
     *
     * @param  list<array{0: float, 1: float}>  $points
     * @return list<list<float|null>>|null
     */
    public function durations(array $points): ?array;
}
