<?php

namespace Systems365\Logistics\Routing;

/**
 * Distances typed by hand (D18 source 1, always available). Computes
 * nothing, so planning keeps the kilometres a dispatcher entered per stop.
 */
class ManualRoutingProvider implements RoutingProvider
{
    public function legs(array $points): ?array
    {
        return null;
    }

    public function durations(array $points): ?array
    {
        return null;
    }
}
