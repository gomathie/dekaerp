<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Systems365\Fleet\Models\FuelEntry;

/**
 * Fuel use in litres per 100 km (Logistics plan WP-15), the one rule for the
 * Fuel log and Logistics' Vehicle costs report.
 *
 * Fuel entries carry no "full tank" tick, so the figure is taken between two
 * odometer readings: the litres put in after the first reading, up to and
 * including the last one, divided by the distance between the two readings.
 * The first reading's own litres are left out because they replaced fuel
 * burnt before it. Entries without an odometer in between still count their
 * litres: the fuel went into the vehicle on that stretch.
 *
 * Fewer than two readings, or no distance between them, gives null, never a
 * figure from a guessed distance (the cost-per-km rule in VehicleCosts).
 * Over a whole period the figure is fair whatever the fill-ups; for one
 * fill-up it is exact only when both were full tanks, which the screen says.
 */
class FuelConsumption
{
    /**
     * Litres per 100 km for each vehicle, from its fill-ups in the period.
     * Reads through the company-scoped model, like the report that calls it.
     *
     * @param  array<int>|null  $vehicleIds  null for every vehicle
     * @return array<int, float|null>
     */
    public function forPeriod(CarbonInterface $from, CarbonInterface $until, ?array $vehicleIds = null): array
    {
        return FuelEntry::query()
            ->when($vehicleIds !== null, fn ($query) => $query->whereIn('vehicle_id', $vehicleIds))
            ->whereBetween('filled_at', [$from->copy()->startOfDay(), $until->copy()->endOfDay()])
            ->orderBy('filled_at')
            ->orderBy('id')
            ->get(['id', 'vehicle_id', 'filled_at', 'litres', 'odometer'])
            ->groupBy('vehicle_id')
            ->map(fn (Collection $entries): ?float => static::measure($entries))
            ->all();
    }

    /**
     * Litres per 100 km since the vehicle's previous fill-up with an odometer
     * reading. Null when this entry has no reading or there is none before.
     *
     * Read past the scopes but held to the entry's own vehicle and company:
     * the entry is already one the person may see, and a scoped read would
     * depend on who looks (another company active, an ownership scope).
     */
    public function sinceLastFill(FuelEntry $entry): ?float
    {
        if ($entry->odometer === null || $entry->filled_at === null) {
            return null;
        }

        $sameVehicle = fn () => FuelEntry::withoutGlobalScopes()
            ->where('vehicle_id', $entry->vehicle_id)
            ->where('company_id', $entry->company_id);

        $previous = $sameVehicle()
            ->whereNotNull('odometer')
            ->where(fn ($query) => $query
                ->where('filled_at', '<', $entry->filled_at)
                ->orWhere(fn ($query) => $query->where('filled_at', $entry->filled_at)->where('id', '<', $entry->getKey())))
            ->orderByDesc('filled_at')
            ->orderByDesc('id')
            ->first(['id', 'filled_at', 'odometer']);

        if (! $previous) {
            return null;
        }

        $between = $sameVehicle()
            ->where('filled_at', '>=', $previous->filled_at)
            ->where('filled_at', '<=', $entry->filled_at)
            ->orderBy('filled_at')
            ->orderBy('id')
            ->get(['id', 'filled_at', 'litres', 'odometer'])
            // Same-moment entries outside the stretch are cut by id order.
            ->filter(fn (FuelEntry $row): bool => ! ($row->filled_at->equalTo($previous->filled_at) && $row->id < $previous->id)
                && ! ($row->filled_at->equalTo($entry->filled_at) && $row->id > $entry->id))
            ->values();

        return static::measure($between);
    }

    /**
     * @param  Collection<int, FuelEntry>  $entries  one vehicle, oldest first
     */
    public static function measure(Collection $entries): ?float
    {
        $readings = $entries->filter(fn (FuelEntry $entry): bool => $entry->odometer !== null)->values();

        if ($readings->count() < 2) {
            return null;
        }

        $first = $readings->first();
        $last = $readings->last();
        $distance = (float) $last->odometer - (float) $first->odometer;

        if ($distance <= 0) {
            return null;
        }

        $firstIndex = $entries->search(fn (FuelEntry $entry): bool => $entry->is($first));
        $lastIndex = $entries->search(fn (FuelEntry $entry): bool => $entry->is($last));

        $litres = $entries
            ->slice($firstIndex + 1, $lastIndex - $firstIndex)
            ->sum(fn (FuelEntry $entry): float => (float) $entry->litres);

        return round($litres / $distance * 100, 1);
    }
}
