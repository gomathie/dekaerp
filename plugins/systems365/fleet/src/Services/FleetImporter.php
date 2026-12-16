<?php

namespace Systems365\Fleet\Services;

use Illuminate\Support\Facades\DB;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Maintenance\Models\Equipment;
use Systems365\PluginManager\Package;

class FleetImporter
{
    /**
     * @param  array<int>  $employeeIds
     * @return array{created: int, skipped: int}
     */
    public function driversFromEmployees(array $employeeIds): array
    {
        $created = 0;
        $skipped = 0;

        Employee::query()
            ->whereKey($employeeIds)
            ->orderBy('id')
            ->get()
            ->each(function (Employee $employee) use (&$created, &$skipped): void {
                if (! $employee->company_id) {
                    $skipped++;

                    return;
                }

                FleetAccess::ensureEnabled((int) $employee->company_id);

                DB::transaction(function () use ($employee, &$created, &$skipped): void {
                    if (Driver::query()->where('employee_id', $employee->id)->exists()) {
                        $skipped++;

                        return;
                    }

                    Driver::query()->create([
                        'name'        => $employee->name,
                        'phone'       => $employee->work_phone ?? $employee->mobile_phone,
                        'employee_id' => $employee->id,
                        'company_id'  => $employee->company_id,
                        'is_active'   => true,
                    ]);

                    $created++;
                });
            });

        return compact('created', 'skipped');
    }

    /**
     * @param  array<int>  $equipmentIds
     * @return array{created: int, skipped: int}
     */
    public function vehiclesFromMaintenanceEquipment(array $equipmentIds): array
    {
        if (! Package::isPluginInstalled('maintenance')) {
            return ['created' => 0, 'skipped' => count($equipmentIds)];
        }

        $created = 0;
        $skipped = 0;

        Equipment::query()
            ->whereKey($equipmentIds)
            ->orderBy('id')
            ->get()
            ->each(function (Equipment $equipment) use (&$created, &$skipped): void {
                if (! $equipment->company_id) {
                    $skipped++;

                    return;
                }

                FleetAccess::ensureEnabled((int) $equipment->company_id);

                DB::transaction(function () use ($equipment, &$created, &$skipped): void {
                    $registration = $this->registrationFromEquipment($equipment);

                    if (
                        Vehicle::query()->where('equipment_id', $equipment->id)->exists()
                        || static::registrationTaken((int) $equipment->company_id, $registration)
                    ) {
                        $skipped++;

                        return;
                    }

                    Vehicle::query()->create([
                        'registration_no' => $registration,
                        'name'            => $equipment->name,
                        'equipment_id'    => $equipment->id,
                        'company_id'      => $equipment->company_id,
                        'is_active'       => true,
                    ]);

                    $created++;
                });
            });

        return compact('created', 'skipped');
    }

    /**
     * Is this registration already used in the company? The one rule for
     * every path that creates vehicles (equipment, spreadsheet import, WP-21).
     *
     * Read past the scopes on purpose: the unique key (company_id,
     * registration_no) counts soft-deleted vehicles too, and a scoped miss
     * (another company active, a deleted vehicle) let the insert reach the
     * database and fail there instead of being reported as a skip.
     */
    public static function registrationTaken(int $companyId, string $registration): bool
    {
        return Vehicle::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(registration_no) = ?', [mb_strtolower(trim($registration))])
            ->exists();
    }

    /**
     * Is a driver with this licence number already in the company? Drivers
     * have no unique key, so this is what stops a second import of the same
     * file from doubling every driver (WP-21). Deleted drivers do not count.
     */
    public static function licenceTaken(int $companyId, string $licenceNumber): bool
    {
        return Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->whereRaw('LOWER(license_number) = ?', [mb_strtolower(trim($licenceNumber))])
            ->exists();
    }

    protected function registrationFromEquipment(Equipment $equipment): string
    {
        return filled($equipment->serial_no)
            ? $equipment->serial_no
            : ($equipment->partner_ref ?: 'EQ-'.$equipment->id);
    }
}
