<?php

namespace Systems365\Fleet\Models\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Support\Exceptions\CompanyMismatchException;

/**
 * Rules shared by fuel and service entries (WP-15, O2), held in the model
 * so every writer meets them:
 *  - Fleet on for the entry's company when a person saves (Gate::before
 *    lets a super admin skip the policy);
 *  - a receipt path only of the shape FleetFiles stores, never one typed
 *    into a request;
 *  - a driver of the vehicle's own company;
 *  - an entry Logistics booked as an expense is not deleted here: the
 *    expense would be left behind with nothing to explain it.
 *
 * Boots after InheritsParentCompany (trait order), so company_id is the
 * vehicle's by the time these run.
 */
trait IsVehicleCost
{
    public static function bootIsVehicleCost(): void
    {
        static::saving(function (self $entry): void {
            if (Auth::check()) {
                FleetAccess::ensureEnabled((int) $entry->company_id);
            }

            if ($entry->isDirty('receipt_path') && filled($entry->receipt_path) && ! FleetFiles::isPath($entry->receipt_path, static::FILE_DIRECTORY)) {
                throw ValidationException::withMessages(['receipt_path' => __('fleet::records.errors.file-type')]);
            }

            if ($entry->getAttribute('driver_id') && $entry->isDirty(['driver_id', 'company_id'])) {
                $driverCompanyId = Driver::withoutGlobalScopes()->withTrashed()->whereKey($entry->getAttribute('driver_id'))->value('company_id');

                if ($driverCompanyId === null || (int) $driverCompanyId !== (int) $entry->company_id) {
                    throw CompanyMismatchException::between(class_basename($entry), 'Driver');
                }
            }
        });

        static::deleting(function (self $entry): void {
            if ($entry->expense_id) {
                throw ValidationException::withMessages(['expense_id' => __('fleet::records.errors.cost-has-expense')]);
            }
        });
    }
}
