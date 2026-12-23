<?php

namespace Systems365\Logistics\Support;

use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Models\Driver;
use Systems365\Logistics\Models\Trip;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;

/**
 * Who is a driver on the phone (user decision, 2026-12-23): a person whose
 * own employee record, in that company, is the employee of an active Fleet
 * driver of that company. The one rule for the driver API's reads, its
 * writes and `/me`'s `driver` flag.
 *
 * Membership first: a global role is true for every company id. Every read
 * goes past the scopes and filters the company explicitly, so a driver
 * profile or employee of another company never counts. A trip is the
 * driver's only while it names their own driver profile: a driver never
 * reaches a colleague's trip, whatever permissions their role holds.
 */
class DriverAccess
{
    public static function driverFor(?User $user, int $companyId): ?Driver
    {
        if (! $user instanceof User || ! $user->is_active || $companyId === 0
            || ! in_array($companyId, app(TenantRoleResolver::class)->membershipIds($user), true)
            || ! LogisticsAccess::enabledFor($companyId)) {
            return null;
        }

        $employeeIds = Employee::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->pluck('id');

        if ($employeeIds->isEmpty()) {
            return null;
        }

        return Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereIn('employee_id', $employeeIds)
            ->orderBy('id')
            ->first();
    }

    public static function isDriver(?User $user, int $companyId): bool
    {
        return self::driverFor($user, $companyId) !== null;
    }

    public static function mayDriveTrip(?User $user, Trip $trip): bool
    {
        $driver = self::driverFor($user, (int) $trip->company_id);

        return $driver !== null && (int) $trip->driver_id === (int) $driver->getKey();
    }
}
