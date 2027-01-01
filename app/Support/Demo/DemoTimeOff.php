<?php

namespace App\Support\Demo;

use Illuminate\Support\Carbon;
use Systems365\Employee\Models\Employee;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\TimeOff\Enums\State;
use Systems365\TimeOff\Models\Leave;
use Systems365\TimeOff\Models\LeaveAllocation;
use Systems365\TimeOff\Models\LeaveType;
use Systems365\TimeOff\Traits\TimeOffHelper;

/**
 * Annual and sick leave types, an allocation of each for five demo
 * employees, and leave requests that are approved, pending and refused.
 *
 * Time off has no service class: its screens prepare a request with
 * TimeOffHelper::mutateTimeOffData() (duration, overlap and allocation
 * checks) and approve or refuse by changing the state. This does the
 * same, and a request the helper refuses stops the section instead of
 * being saved anyway.
 */
class DemoTimeOff
{
    public const MARK = 'Demo leave:';

    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('time-off') || ! PluginEntitlement::enabledForCompany('time-off', $companyId)) {
            return 'skipped: Time off is not available for this company.';
        }

        if (Leave::withoutGlobalScopes()->where('company_id', $companyId)->where('private_name', 'like', self::MARK.'%')->exists()) {
            return 'skipped: demo leave requests already there.';
        }

        $employees = Employee::withoutGlobalScopes()->where('company_id', $companyId)->whereNull('deleted_at')->orderBy('id')->limit(5)->get()->values();

        if ($employees->count() < 4) {
            return 'skipped: not enough employees yet: run the "hr" section first.';
        }

        $annual = $this->type($companyId, 'Annual leave', '#22c55e');
        $sick = $this->type($companyId, 'Sick leave', '#ef4444');
        $year = now()->year;

        foreach ($employees as $employee) {
            $this->allocate($companyId, $employee, $annual, "Annual leave {$year}", 21);
            $this->allocate($companyId, $employee, $sick, "Sick leave {$year}", 10);
        }

        // [employee, type, days from today (moved to a Monday), working days, state, description]
        $descriptions = $demo->profile()->extras()['leave_descriptions'] ?? ['family visit to Takoradi', 'end of year rest', 'flu, doctor\'s note attached', 'busy loading week', 'clinic appointment'];
        $plans = [
            [0, $annual, 40, 3, State::VALIDATE_TWO, $descriptions[0]],
            [1, $annual, 50, 5, State::CONFIRM, $descriptions[1]],
            [2, $sick, -20, 2, State::VALIDATE_TWO, $descriptions[2]],
            [3, $annual, 60, 2, State::REFUSE, $descriptions[3]],
            [4 % $employees->count(), $sick, -35, 1, State::CONFIRM, $descriptions[4]],
        ];

        $helper = new class
        {
            use TimeOffHelper;

            /** The screens stop the save here; so does the demo. */
            public function halt(): void
            {
                throw new \RuntimeException('The time off rules refused a demo request (overlap or allocation).');
            }
        };

        foreach ($plans as [$index, $type, $offset, $days, $state, $description]) {
            $employee = $employees[$index];
            $from = Carbon::today()->addDays($offset)->startOfWeek();
            $to = $from->copy()->addDays($days - 1);

            // Future requests can cross New Year, so the request needs an
            // allocation for its actual year instead of only today's year.
            if (($demo->profile()->extras()['allocate_request_year'] ?? false) && $from->year !== $year) {
                $this->allocate($companyId, $employee, $type, $type->name.' '.$from->year, $type->id === $annual->id ? 21 : 10, $from->year);
            }

            $data = $helper->mutateTimeOffData([
                'employee_id'       => $employee->id,
                'department_id'     => $employee->department_id,
                'holiday_status_id' => $type->id,
                'request_date_from' => $from->toDateString(),
                'request_date_to'   => $to->toDateString(),
                'private_name'      => self::MARK.' '.$description,
            ]);
            $data['company_id'] ??= $companyId;

            $leave = Leave::query()->create($data);

            if ($state !== State::CONFIRM) {
                $leave->update(['state' => $state->value]);
            }
        }

        return '2 leave types, '.($employees->count() * 2).' allocations, '.count($plans).' requests (approved, pending, refused).';
    }

    protected function type(int $companyId, string $name, string $color): LeaveType
    {
        return LeaveType::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
            ->where('name', $name)->whereNull('deleted_at')->first()
            ?? LeaveType::query()->create([
                'name'                       => $name,
                'color'                      => $color,
                'company_id'                 => $companyId,
                'leave_validation_type'      => 'hr',
                'allocation_validation_type' => 'hr',
                'requires_allocation'        => 'yes',
                'employee_requests'          => 'yes',
                'time_type'                  => 'leave',
                'request_unit'               => 'day',
                'is_active'                  => true,
                'show_on_dashboard'          => true,
            ]);
    }

    /**
     * An approved allocation, as the allocation screen's Approve does.
     */
    protected function allocate(int $companyId, Employee $employee, LeaveType $type, string $name, int $days, ?int $year = null): void
    {
        $exists = LeaveAllocation::withoutGlobalScopes()->where('employee_id', $employee->id)->where('holiday_status_id', $type->id)->where('name', $name)->exists();

        if ($exists) {
            return;
        }

        $allocation = LeaveAllocation::query()->create([
            'name'                => $name,
            'holiday_status_id'   => $type->id,
            'employee_id'         => $employee->id,
            'employee_company_id' => $companyId,
            'company_id'          => $companyId,
            'department_id'       => $employee->department_id,
            'allocation_type'     => 'regular',
            'date_from'           => Carbon::create($year ?? now()->year)->startOfYear()->toDateString(),
            'date_to'             => Carbon::create($year ?? now()->year)->endOfYear()->toDateString(),
            'number_of_days'      => $days,
        ]);

        $allocation->update(['state' => State::VALIDATE_TWO->value]);
    }
}
