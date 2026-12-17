<?php

namespace Systems365\Fleet\Services\Telematics;

/**
 * Distance along GPS points, for a platform with no mileage figure (Fleet plan
 * §5: "GPS (from track)") and for VB12's "did this vehicle move".
 */
class TrackDistance
{
    /**
     * A jump faster than this between two points is a bad fix, not driving,
     * and is left out (Fleet plan §5: "jumps that are physically impossible").
     */
    public const MAX_PLAUSIBLE_KMH = 250;

    public static function between(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Kilometres along points in time order.
     *
     * @param  list<array{0: float, 1: float, 2: int}>  $points  latitude, longitude, unix time
     */
    public static function along(array $points): float
    {
        $total = 0.0;
        $previous = null;

        foreach ($points as $point) {
            if ($previous !== null) {
                $km = static::between($previous[0], $previous[1], $point[0], $point[1]);
                $hours = max(1, $point[2] - $previous[2]) / 3600;

                if ($km / $hours > static::MAX_PLAUSIBLE_KMH) {
                    // Skip the bad point and measure the next from the last good one.
                    continue;
                }

                $total += $km;
            }

            $previous = $point;
        }

        return round($total, 1);
    }
}
