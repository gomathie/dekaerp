<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;

/**
 * One odometer timeline per vehicle (Logistics plan §6b O3), fed by fuel and
 * service entries and booking pick-ups and returns, plus sources other
 * plugins add: Logistics adds trips through addSource(), because Fleet must
 * not name a Logistics class (the VehicleAvailability::busyWhen() shape).
 *
 * assertNotBelow() is the one check that catches a typing mistake: a reading
 * lower than the highest one recorded at or before that moment. Bookings
 * keep their own pick-up and return rule (VB9).
 *
 * Every read is past the scopes but held to the vehicle's own company.
 */
class OdometerHistory
{
    /**
     * @var array<string, Closure(Vehicle, ?CarbonInterface, int): iterable<array{at: CarbonInterface, km: float, source: string}>>
     */
    protected static array $sources = [];

    /**
     * @param  Closure(Vehicle, ?CarbonInterface, int): iterable<array{at: CarbonInterface, km: float, source: string}>  $readings
     */
    public static function addSource(string $key, Closure $readings): void
    {
        static::$sources[$key] = $readings;
    }

    /**
     * Readings, newest first.
     *
     * @return Collection<int, array{at: CarbonImmutable, km: float, source: string}>
     */
    public function timeline(Vehicle $vehicle, ?CarbonInterface $until = null, int $limit = 30): Collection
    {
        $readings = collect();

        foreach ($this->sources() as $source) {
            foreach ($source($vehicle, $until, $limit) as $reading) {
                $readings->push([
                    'at'     => CarbonImmutable::instance($reading['at']),
                    'km'     => (float) $reading['km'],
                    'source' => (string) $reading['source'],
                ]);
            }
        }

        return $readings
            ->sortByDesc(fn (array $reading): string => $reading['at']->toIso8601String())
            ->take($limit)
            ->values();
    }

    /**
     * The highest reading at or before a moment.
     *
     * @return array{at: CarbonImmutable, km: float, source: string}|null
     */
    public function highestUntil(Vehicle $vehicle, CarbonInterface $at): ?array
    {
        return $this->timeline($vehicle, $at, 50)->sortByDesc('km')->first();
    }

    /**
     * Refuses a reading lower than the vehicle's highest one up to that
     * moment: odometers do not run backwards, and a lower figure is almost
     * always a typing mistake that would spoil every km figure after it.
     */
    public function assertNotBelow(Vehicle $vehicle, ?float $km, CarbonInterface $at, string $field = 'odometer'): void
    {
        if ($km === null) {
            return;
        }

        $highest = $this->highestUntil($vehicle, $at);

        if ($highest && $km < $highest['km']) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.odometer-lower', [
                'reading' => number_format($km, 1),
                'last'    => number_format($highest['km'], 1),
                'date'    => $highest['at']->toFormattedDateString(),
                'source'  => __('fleet::records.odometer.sources.'.$highest['source']),
            ])]);
        }
    }

    /**
     * @return array<string, Closure>
     */
    protected function sources(): array
    {
        return [
            'fuel' => fn (Vehicle $vehicle, ?CarbonInterface $until, int $limit): Collection => FuelEntry::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->getKey())
                ->where('company_id', $vehicle->company_id)
                ->whereNotNull('odometer')
                ->when($until, fn ($query) => $query->where('filled_at', '<=', $until))
                ->latest('filled_at')
                ->limit($limit)
                ->get(['filled_at', 'odometer'])
                ->map(fn (FuelEntry $entry): array => ['at' => $entry->filled_at, 'km' => (float) $entry->odometer, 'source' => 'fuel']),

            'service' => fn (Vehicle $vehicle, ?CarbonInterface $until, int $limit): Collection => ServiceEntry::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->getKey())
                ->where('company_id', $vehicle->company_id)
                ->whereNotNull('odometer')
                ->when($until, fn ($query) => $query->where('serviced_at', '<=', $until->toDateString()))
                ->latest('serviced_at')
                ->limit($limit)
                ->get(['serviced_at', 'odometer'])
                ->map(fn (ServiceEntry $entry): array => ['at' => $entry->serviced_at, 'km' => (float) $entry->odometer, 'source' => 'service']),

            'booking' => fn (Vehicle $vehicle, ?CarbonInterface $until, int $limit): Collection => VehicleBooking::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('vehicle_id', $vehicle->getKey())
                ->where('company_id', $vehicle->company_id)
                ->whereNotNull('checked_out_at')
                ->when($until, fn ($query) => $query->where('checked_out_at', '<=', $until))
                ->latest('checked_out_at')
                ->limit($limit)
                ->get(['checked_out_at', 'odometer_out', 'checked_in_at', 'odometer_in'])
                ->flatMap(fn (VehicleBooking $booking): array => array_values(array_filter([
                    $booking->odometer_out !== null ? ['at' => $booking->checked_out_at, 'km' => (float) $booking->odometer_out, 'source' => 'booking'] : null,
                    $booking->odometer_in !== null && $booking->checked_in_at && (! $until || $booking->checked_in_at->lte($until))
                        ? ['at' => $booking->checked_in_at, 'km' => (float) $booking->odometer_in, 'source' => 'booking'] : null,
                ]))),

            ...static::$sources,
        ];
    }
}
