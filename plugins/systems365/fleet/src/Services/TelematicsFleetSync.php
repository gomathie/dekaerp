<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Fleet\Contracts\TelematicsDriver;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\Telematics\TelematicsDrivers;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * Vehicles from a company's GPS platform, for every platform (Fleet plan T1,
 * D21). The drivers only read; every write is here.
 *
 * - Match on the platform's agent or device id first, then on the plate,
 *   within the company only (read past the scopes, filtered by its id), so
 *   another company's vehicle is never matched.
 * - The platform owns only its own fields: plate, name, device and agent id,
 *   last position. Everything else (bookable, ownership, capacity, type) is
 *   DEKA's and never touched.
 * - A vehicle that came from the platform and is no longer listed is only
 *   counted (`missing`), never deactivated or deleted (decided 2026-12-15 at
 *   merge): a platform that leaves one unit out of a reply, or a tracker
 *   taken out for repair, would otherwise take a working vehicle off
 *   booking and dispatch, and nothing could tell that from a manager's own
 *   switch-off to turn it back on. A manager decides from the count.
 * - New vehicles start not bookable (VB11).
 * - Every run is recorded (TelematicsRun) with its counts and a safe error.
 */
class TelematicsFleetSync
{
    public const PERMISSION = 'page_fleet_manage_settings';

    /**
     * Who may set up and start a company's GPS sync: an active member of that
     * company (or installation staff working in it) holding the Fleet settings
     * permission there, with the company's Fleet grant. Repeated by every
     * entry point: Gate::before lets a Super Admin skip a policy, and a
     * Livewire call can be sent without the page.
     */
    public function mayManage(?User $user, int $companyId): bool
    {
        if (! $user instanceof User || ! $user->is_active || ! PluginEntitlement::enabledForCompany(FleetAccess::PLUGIN, $companyId)) {
            return false;
        }

        // Membership first: a global role is true for every company id.
        $member = in_array($companyId, app(TenantRoleResolver::class)->membershipIds($user), true)
            || ($user->is(Auth::user()) && app(CompanyContext::class)->seesAllCompanies());

        if (! $member) {
            return false;
        }

        try {
            return $user->hasPermissionInCompany(self::PERMISSION, $companyId);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    /**
     * @return array{created: int, updated: int, skipped: int, missing: int}
     *
     * @throws TelematicsException
     */
    public function syncFleet(int $companyId, ?CompanySetting $settings = null, ?TelematicsDriver $driver = null): array
    {
        $settings ??= CompanySetting::forCompany($companyId);

        return $this->recorded($companyId, $settings, TelematicsRun::KIND_FLEET, function () use ($companyId, $settings, $driver): array {
            $rows = ($driver ?? TelematicsDrivers::for($settings))->vehicles();

            return DB::transaction(fn (): array => $this->apply($companyId, $rows));
        });
    }

    /**
     * Kilometres the GPS platform says a vehicle drove in [from, until), or
     * null when it cannot say (Fleet plan T6, Logistics D18). Always the
     * vehicle's own company's platform and account, never the caller's.
     * "Too frequent" is thrown so a queued caller can back off; any other
     * failure is "not measured", never 0 km.
     *
     * @throws TelematicsException when the platform asks to slow down
     */
    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float
    {
        $companyId = (int) $vehicle->company_id;
        $settings = CompanySetting::forCompany($companyId);

        if (! $companyId || ! FleetAccess::enabledFor($companyId) || ! $settings->hasTelematics()) {
            return null;
        }

        try {
            $driver = TelematicsDrivers::for($settings);

            if (! in_array(TelematicsDriver::CAPABILITY_DISTANCE, $driver->capabilities(), true)) {
                return null;
            }

            return $driver->distance($vehicle, $from, $until);
        } catch (TelematicsException $exception) {
            if ($exception->isTooFrequent()) {
                throw $exception;
            }

            Log::warning('fleet.telematics.distance-failed', ['company_id' => $companyId, 'vehicle_id' => $vehicle->getKey(), 'reason' => $exception->reason]);

            return null;
        }
    }

    /**
     * Runs $work and records it; the error is stored by reason and safe
     * message only, and re-thrown for the caller to show.
     *
     * @param  Closure(): array<string, int>  $work
     * @return array<string, int>
     */
    public function recorded(int $companyId, CompanySetting $settings, string $kind, Closure $work): array
    {
        $run = TelematicsRun::query()->create([
            'company_id'    => $companyId,
            'kind'          => $kind,
            'provider'      => (string) $settings->telematics_provider?->value,
            'status'        => TelematicsRun::STATUS_RUNNING,
            'started_by_id' => Auth::id(),
            'started_at'    => now(),
        ]);

        try {
            $counts = $work();
        } catch (Throwable $exception) {
            $safe = $exception instanceof TelematicsException
                ? $exception
                : TelematicsException::because(TelematicsException::PLATFORM_ERROR, ['code' => 0]);

            $run->forceFill([
                'status'        => TelematicsRun::STATUS_FAILED,
                'error_reason'  => $safe->reason,
                'error_message' => mb_substr($safe->getMessage(), 0, 255),
                'finished_at'   => now(),
            ])->save();

            // Ids and the reason only: no credential, token or answer.
            Log::warning('fleet.telematics.run-failed', [
                'company_id' => $companyId,
                'kind'       => $kind,
                'reason'     => $safe->reason,
                'exception'  => $exception::class,
            ]);

            throw $safe;
        }

        $run->forceFill([
            'status'      => TelematicsRun::STATUS_DONE,
            'counts'      => $counts,
            'finished_at' => now(),
        ])->save();

        return $counts;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, updated: int, skipped: int, missing: int}
     */
    protected function apply(int $companyId, array $rows): array
    {
        // Soft-deleted vehicles are read too, only to avoid re-creating a
        // plate the unique key still holds; they are never updated or restored.
        $vehicles = Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->get();

        $byAgent = $vehicles->filter(fn (Vehicle $v): bool => filled($v->telematics_agent_id))->keyBy(fn (Vehicle $v): string => (string) $v->telematics_agent_id);
        $byDevice = $vehicles->filter(fn (Vehicle $v): bool => filled($v->telematics_device_ref))->keyBy(fn (Vehicle $v): string => (string) $v->telematics_device_ref);
        $byPlate = $vehicles->keyBy(fn (Vehicle $v): string => (string) $v->registration_no);

        $created = $updated = $skipped = 0;
        $seen = [];

        foreach ($rows as $row) {
            $plate = $row['plate'] ?? null;
            $vehicle = ($row['agent_id'] !== null ? $byAgent->get($row['agent_id']) : null)
                ?? ($row['device_ref'] !== null ? $byDevice->get($row['device_ref']) : null)
                ?? ($plate !== null ? $byPlate->get($plate) : null);

            if ($vehicle?->trashed()) {
                $skipped++;

                continue;
            }

            if (! $vehicle) {
                if ($plate === null) {
                    $skipped++;

                    continue;
                }

                $vehicle = Vehicle::query()->create([
                    'registration_no'       => $plate,
                    'name'                  => $row['name'] ?? $plate,
                    'telematics_device_ref' => $row['device_ref'],
                    'telematics_agent_id'   => $row['agent_id'],
                    'is_active'             => true,
                    // VB11: a GPS account also lists lorries and generators;
                    // a manager ticks Bookable per vehicle. Updates below
                    // never touch the flag.
                    'is_bookable'           => false,
                    'company_id'            => $companyId,
                    'creator_id'            => Auth::id(),
                ] + $this->location($row));

                // A platform listing one device twice creates it once.
                $byPlate->put($plate, $vehicle);
                if ($row['agent_id'] !== null) {
                    $byAgent->put($row['agent_id'], $vehicle);
                }

                if ($row['device_ref'] !== null) {
                    $byDevice->put($row['device_ref'], $vehicle);
                }

                $seen[] = $vehicle->getKey();
                $created++;

                continue;
            }

            $changes = array_filter([
                'name'                  => $row['name'] ?? null,
                'telematics_device_ref' => $row['device_ref'],
                'telematics_agent_id'   => $row['agent_id'],
            ], fn ($value): bool => $value !== null) + $this->location($row, $vehicle);

            // The plate is the platform's too, unless another vehicle of the
            // company already carries it (the unique key would refuse it).
            if ($plate !== null && $plate !== $vehicle->registration_no && ! $byPlate->has($plate)) {
                $byPlate->forget($vehicle->registration_no);
                $byPlate->put($plate, $vehicle);
                $changes['registration_no'] = $plate;
            }

            $vehicle->fill($changes);

            if ($vehicle->isDirty()) {
                $vehicle->save();
            }

            $seen[] = $vehicle->getKey();
            $updated++;
        }

        return compact('created', 'updated', 'skipped') + ['missing' => $this->countMissing($companyId, $seen)];
    }

    /**
     * GPS vehicles of the company the platform did not list this time. Read
     * only: see the class comment for why nothing is switched off.
     *
     * @param  list<int>  $seen
     */
    protected function countMissing(int $companyId, array $seen): int
    {
        return Vehicle::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNotIn('id', $seen === [] ? [0] : $seen)
            ->where(fn ($query) => $query->whereNotNull('telematics_device_ref')->orWhereNotNull('telematics_agent_id'))
            ->count();
    }

    /**
     * The platform's last position, only when it is newer than the one held.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function location(array $row, ?Vehicle $vehicle = null): array
    {
        if (($row['latitude'] ?? null) === null || ($row['located_at'] ?? null) === null) {
            return [];
        }

        if ($vehicle?->last_located_at && $vehicle->last_located_at->greaterThan($row['located_at'])) {
            return [];
        }

        return [
            'last_latitude'   => $row['latitude'],
            'last_longitude'  => $row['longitude'],
            'last_located_at' => $row['located_at'],
        ];
    }
}
