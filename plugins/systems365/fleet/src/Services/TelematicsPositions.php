<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Systems365\Fleet\Contracts\TelematicsDriver;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehiclePosition;
use Systems365\Fleet\Services\Telematics\TelematicsDrivers;
use Systems365\Fleet\Services\Telematics\TrackDistance;

/**
 * Stored GPS positions (Fleet plan T5) and VB12's warning: a vehicle that moved
 * while no booking or trip covered that time. A warning only, never a block
 * (decided 2026-12-15).
 *
 * Positions only update vehicles the company already has, matched by agent
 * or device id within that company; creating vehicles is the daily fleet
 * sync's job (TelematicsFleetSync).
 */
class TelematicsPositions
{
    /**
     * Positions say where people were; they are kept as long as the warning
     * and a month's review need, and no longer.
     */
    public const RETENTION_DAYS = 90;

    /**
     * Below this a GPS fix wanders while parked; only farther is "moved".
     */
    public const MOVED_KM = 0.5;

    /**
     * The window the Needs attention item looks back over.
     */
    public const WARNING_DAYS = 7;

    public function __construct(protected VehicleAvailability $availability) {}

    /**
     * @return array{stored: int, unmatched: int, without_cover: int}
     *
     * @throws TelematicsException
     */
    public function sync(int $companyId, ?CompanySetting $settings = null, ?TelematicsDriver $driver = null): array
    {
        $settings ??= CompanySetting::forCompany($companyId);

        return app(TelematicsFleetSync::class)->recorded($companyId, $settings, TelematicsRun::KIND_POSITIONS, function () use ($companyId, $settings, $driver): array {
            return $this->store($companyId, ($driver ?? TelematicsDrivers::for($settings))->positions());
        });
    }

    /**
     * @param  list<array<string, mixed>>  $positions
     * @return array{stored: int, unmatched: int, without_cover: int}
     */
    public function store(int $companyId, array $positions): array
    {
        $vehicles = Vehicle::withoutGlobalScopes()->whereNull('deleted_at')->where('company_id', $companyId)->get();
        $byAgent = $this->index($vehicles, 'telematics_agent_id');
        $byDevice = $this->index($vehicles, 'telematics_device_ref');

        $stored = $unmatched = $withoutCover = 0;

        foreach ($positions as $position) {
            $vehicle = ($position['agent_id'] !== null ? $byAgent->get($position['agent_id']) : null)
                ?? ($position['device_ref'] !== null ? $byDevice->get($position['device_ref']) : null);

            if (! $vehicle) {
                $unmatched++;

                continue;
            }

            $at = CarbonImmutable::instance($position['located_at']);

            if (VehiclePosition::withoutGlobalScopes()->where('vehicle_id', $vehicle->getKey())->where('located_at', $at)->exists()) {
                continue;
            }

            $uncovered = $this->movedWithoutCover($vehicle, $position, $at);

            VehiclePosition::query()->create([
                'vehicle_id'    => $vehicle->getKey(),
                'latitude'      => $position['latitude'],
                'longitude'     => $position['longitude'],
                'speed_kmh'     => $position['speed_kmh'] ?? null,
                'located_at'    => $at,
                'without_cover' => $uncovered,
            ]);

            if (! $vehicle->last_located_at || $vehicle->last_located_at->lessThan($at)) {
                $vehicle->forceFill([
                    'last_latitude'   => $position['latitude'],
                    'last_longitude'  => $position['longitude'],
                    'last_located_at' => $at,
                ])->save();
            }

            $stored++;
            $withoutCover += (int) $uncovered;
        }

        return ['stored' => $stored, 'unmatched' => $unmatched, 'without_cover' => $withoutCover];
    }

    /**
     * Deletes positions past RETENTION_DAYS. Housekeeping by query, for every
     * company at once: nothing a person entered is removed.
     */
    public function prune(): int
    {
        return VehiclePosition::withoutGlobalScopes()
            ->where('located_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->delete();
    }

    /**
     * Vehicles of a company that moved with no booking or trip in the last
     * WARNING_DAYS, for the Needs attention item.
     */
    public function vehiclesWithoutCover(int $companyId): int
    {
        return VehiclePosition::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('without_cover', true)
            ->where('located_at', '>=', now()->subDays(self::WARNING_DAYS))
            ->distinct()
            ->count('vehicle_id');
    }

    /**
     * Moved since the previous stored position, and nothing covers the time
     * between the two. The first position of a vehicle is never a warning:
     * there is nothing to compare it with.
     *
     * @param  array<string, mixed>  $position
     */
    protected function movedWithoutCover(Vehicle $vehicle, array $position, CarbonImmutable $at): bool
    {
        $previous = VehiclePosition::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->getKey())
            ->where('located_at', '<', $at)
            ->latest('located_at')
            ->first();

        if (! $previous) {
            return false;
        }

        $km = TrackDistance::between((float) $previous->latitude, (float) $previous->longitude, (float) $position['latitude'], (float) $position['longitude']);

        if ($km < self::MOVED_KM) {
            return false;
        }

        return ! $this->availability->isAccountedFor($vehicle, $previous->located_at, $at);
    }

    /**
     * @param  Collection<int, Vehicle>  $vehicles
     * @return Collection<string, Vehicle>
     */
    protected function index(Collection $vehicles, string $column): Collection
    {
        return $vehicles->filter(fn (Vehicle $vehicle): bool => filled($vehicle->{$column}))
            ->keyBy(fn (Vehicle $vehicle): string => (string) $vehicle->{$column});
    }
}
