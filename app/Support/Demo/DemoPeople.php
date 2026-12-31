<?php

namespace App\Support\Demo;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Systems365\Attendance\Enums\Source;
use Systems365\Attendance\Models\Attendance;
use Systems365\Attendance\Services\CompanyProvisioner;
use Systems365\Employee\Models\Department;
use Systems365\Employee\Models\Employee;
use Systems365\Maintenance\Models\Equipment;
use Systems365\Maintenance\Models\EquipmentCategory;
use Systems365\Maintenance\Models\MaintenanceRequest;
use Systems365\Maintenance\Models\Stage;
use Systems365\Maintenance\Models\Team;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\ProjectStage;
use Systems365\Project\Models\Task;
use Systems365\Project\Models\Timesheet;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Recruitment\Models\JobPosition;
use Systems365\TimeOff\Enums\State;
use Systems365\TimeOff\Models\Leave;
use Systems365\TimeOff\Models\LeaveType;
use Throwable;

/**
 * People: departments and employees, then whichever HR modules are
 * installed: attendance history, time off requests, a project with tasks
 * and timesheets, maintenance equipment and requests, and a job opening
 * with applicants. Each module is its own savepoint, so one refusal does
 * not lose the others.
 */
class DemoPeople
{
    protected DemoPopulator $demo;

    /** @var list<string> */
    protected array $notes = [];

    /** @var array<string, Employee> */
    protected array $employees = [];

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;

        if (! $demo->installedPlugin('employees')) {
            return 'skipped: Employees is not installed.';
        }

        $companyId = $demo->company()->id;
        $created = 0;

        foreach ($this->demo->profile()->employees() as $index => [$name, $title, $departmentName]) {
            $employee = Employee::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $name)->whereNull('deleted_at')->first();

            if (! $employee) {
                $employee = Employee::query()->create([
                    'name'          => $name,
                    'job_title'     => $title,
                    'department_id' => $this->department($departmentName)->id,
                    'work_email'    => Str::slug($name, '.').'@'.$this->demo->profile()->emailDomain(),
                    'mobile_phone'  => sprintf($demo->profile()->extras()['employee_phone_format'] ?? '+233 24 600 %04d', 100 + $index),
                    'company_id'    => $companyId,
                ]);
                $created++;
            }

            $this->employees[$name] = $employee;
        }

        $this->savepoint('attendance', fn () => $this->attendance());
        // The historical HR examples describe a water factory. Other
        // profiles opt out and supply their own sections instead.
        if ($demo->profile()->extras()['legacy_people_examples'] ?? true) {
            $this->savepoint('time off', fn () => $this->timeOff());
            $this->savepoint('projects', fn () => $this->project());
            $this->savepoint('maintenance', fn () => $this->maintenance());
            $this->savepoint('recruitment', fn () => $this->recruitment());
        }

        return trim("{$created} employee(s). ".implode(' ', $this->notes));
    }

    protected function department(string $name): Department
    {
        $companyId = $this->demo->company()->id;

        return Department::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $name)->first()
            ?? Department::query()->create(['name' => $name, 'company_id' => $companyId]);
    }

    /**
     * Past working days. Clocking in and out records only "now", so history
     * is entered the way a manager enters a missed day (source Manager).
     */
    protected function attendance(): void
    {
        if (! $this->demo->installedPlugin('attendances')) {
            return;
        }

        $company = $this->demo->company();
        app(CompanyProvisioner::class)->enable($company);

        if (Attendance::withoutGlobalScopes()->where('company_id', $company->id)->where('note', 'Demo attendance')->exists()) {
            return;
        }

        $day = now()->subWeeks(3)->startOfWeek();
        $rows = 0;

        while ($day->lt(now()->startOfDay())) {
            if ($day->isWeekday()) {
                foreach (array_slice(array_values($this->employees), 0, 8) as $index => $employee) {
                    $in = $day->copy()->setTime(7, 45 + ($index * 4) % 14);
                    $out = $day->copy()->setTime(17, ($index * 7) % 45);
                    Attendance::query()->create([
                        'company_id'     => $company->id,
                        'employee_id'    => $employee->id,
                        'check_in_at'    => $in,
                        'check_out_at'   => $out,
                        'worked_minutes' => (int) $in->diffInMinutes($out),
                        'source_in'      => Source::Manager,
                        'source_out'     => Source::Manager,
                        'note'           => 'Demo attendance',
                    ]);
                    $rows++;
                }
            }

            $day->addDay();
        }

        $this->notes[] = "{$rows} attendance rows.";
    }

    protected function timeOff(): void
    {
        if (! $this->demo->installedPlugin('time-off')) {
            return;
        }

        $companyId = $this->demo->company()->id;

        if (Leave::withoutGlobalScopes()->where('company_id', $companyId)->where('private_name', 'like', 'Demo:%')->exists()) {
            return;
        }

        $type = LeaveType::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
            ->orderBy('id')->first()
            ?? LeaveType::query()->create([
                'name'      => 'Annual leave', 'company_id' => $companyId, 'leave_validation_type' => 'hr', 'requires_allocation' => 'no',
                'time_type' => 'leave', 'request_unit' => 'day', 'is_active' => true,
            ]);

        $plans = [
            ['Yaw Darko', 20, 3, State::VALIDATE_TWO, 'Demo: family visit'],
            ['Akosua Frimpong', -10, 2, State::VALIDATE_TWO, 'Demo: medical appointment'],
            ['Esi Quaye', 12, 5, State::CONFIRM, 'Demo: annual leave'],
            ['Kofi Boateng', 30, 1, State::CONFIRM, 'Demo: wedding'],
        ];

        foreach ($plans as [$name, $offset, $days, $state, $label]) {
            $employee = $this->employees[$name];
            $from = now()->addDays($offset)->startOfDay();
            $to = $from->copy()->addDays($days - 1);

            Leave::query()->create([
                'employee_id'         => $employee->id,
                'employee_company_id' => $companyId,
                'company_id'          => $companyId,
                'department_id'       => $employee->department_id,
                'holiday_status_id'   => $type->id,
                'private_name'        => $label,
                'state'               => $state,
                'request_date_from'   => $from->toDateString(),
                'request_date_to'     => $to->toDateString(),
                'date_from'           => $from->copy()->setTime(8, 0),
                'date_to'             => $to->copy()->setTime(17, 0),
                'number_of_days'      => $days,
                'duration_display'    => $days.' days',
            ]);
        }

        $this->notes[] = '4 time off requests.';
    }

    protected function project(): void
    {
        if (! $this->demo->installedPlugin('projects')) {
            return;
        }

        $companyId = $this->demo->company()->id;
        $name = 'Kumasi Distribution Centre Fit-out';

        if (Project::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $name)->exists()) {
            return;
        }

        $stage = ProjectStage::withoutGlobalScopes()
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))->orderBy('sort')->first();

        $project = Project::query()->create([
            'name'             => $name,
            'description'      => 'Shelving, cold room and dispatch bay for the new Kumasi depot.',
            'visibility'       => 'internal',
            'start_date'       => now()->subMonths(2)->toDateString(),
            'end_date'         => now()->addMonths(1)->toDateString(),
            'allocated_hours'  => 320,
            'allow_timesheets' => true,
            'is_active'        => true,
            'stage_id'         => $stage?->id,
            'partner_id'       => $this->demo->contact($this->demo->profile()->customers()[1][0])?->id,
            'user_id'          => $this->demo->user()->id,
            'company_id'       => $companyId,
        ]);

        $tasks = [['Site survey', 'done', 16], ['Order shelving', 'done', 8], ['Install cold room', 'in_progress', 60], ['Staff training', 'in_progress', 24]];
        $hours = 0;

        foreach ($tasks as $index => [$title, $state, $allocated]) {
            $task = Task::query()->create([
                'title'           => $title,
                'state'           => $state,
                'allocated_hours' => $allocated,
                'project_id'      => $project->id,
                'is_active'       => true,
                'deadline'        => now()->addDays(10 * $index - 20)->toDateString(),
                'company_id'      => $companyId,
            ]);

            if ($this->demo->installedPlugin('timesheets')) {
                foreach ([1, 2] as $entry) {
                    $timesheet = new Timesheet([
                        'type'        => 'timesheet',
                        'name'        => $title.' work',
                        'date'        => now()->subDays(30 - $index * 5 - $entry)->toDateString(),
                        'unit_amount' => 3 + $entry,
                        'amount'      => 0,
                        'user_id'     => $this->demo->user()->id,
                        'company_id'  => $companyId,
                    ]);
                    $timesheet->forceFill(['project_id' => $project->id, 'task_id' => $task->id])->save();
                    $hours += 3 + $entry;
                }
            }
        }

        $this->notes[] = "1 project, 4 tasks, {$hours} hours logged.";
    }

    protected function maintenance(): void
    {
        if (! $this->demo->installedPlugin('maintenance')) {
            return;
        }

        $companyId = $this->demo->company()->id;

        if (Equipment::withoutGlobalScopes()->where('company_id', $companyId)->where('name', 'Sachet Filling Machine 1')->exists()) {
            return;
        }

        $team = Team::withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? Team::query()->create(['name' => 'Northstar Maintenance', 'company_id' => $companyId]);
        $category = EquipmentCategory::withoutGlobalScopes()->where('company_id', $companyId)->where('name', 'Production machines')->first()
            ?? EquipmentCategory::query()->create(['name' => 'Production machines', 'company_id' => $companyId]);
        $stage = Stage::query()->orderBy('sort')->first();

        $equipment = collect([
            ['Sachet Filling Machine 1', 'SFM-2200', 'NS-SFM-0001'],
            ['Sachet Filling Machine 2', 'SFM-2200', 'NS-SFM-0002'],
            ['Water Treatment Unit', 'RO-5000', 'NS-RO-0001'],
            ['Standby Generator 60kVA', 'Perkins 60', 'NS-GEN-0001'],
        ])->map(fn (array $row) => Equipment::query()->create([
            'name'                => $row[0], 'model' => $row[1], 'serial_no' => $row[2], 'location' => 'Factory floor',
            'effective_date'      => now()->subYear()->toDateString(), 'cost' => 25000, 'category_id' => $category->id,
            'maintenance_team_id' => $team->id, 'company_id' => $companyId,
        ]));

        foreach ([
            [0, 'Replace sealing jaw', 'corrective', -12],
            [2, 'Quarterly membrane cleaning', 'preventive', 5],
            [3, 'Generator oil change', 'preventive', 14],
        ] as [$index, $name, $type, $offset]) {
            MaintenanceRequest::query()->create([
                'name'                => $name, 'maintenance_type' => $type, 'priority' => '1', 'equipment_id' => $equipment[$index]->id,
                'requested_at'        => now()->subDays(14)->toDateString(), 'scheduled_at' => now()->addDays($offset),
                'duration'            => 2, 'stage_id' => $stage?->id, 'category_id' => $category->id,
                'maintenance_team_id' => $team->id, 'user_id' => $this->demo->user()->id, 'company_id' => $companyId,
            ]);
        }

        $this->notes[] = '4 machines, 3 maintenance requests.';
    }

    protected function recruitment(): void
    {
        if (! $this->demo->installedPlugin('recruitments')) {
            return;
        }

        $companyId = $this->demo->company()->id;
        $title = 'Delivery Driver (Class C)';

        if (JobPosition::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $title)->exists()) {
            return;
        }

        $job = JobPosition::query()->create([
            'name'              => $title,
            'description'       => 'Deliver bottled water and dispensers across Greater Accra.',
            'requirements'      => 'Valid Class C licence, 3 years experience.',
            'department_id'     => $this->department('Logistics')->id,
            'no_of_recruitment' => 2,
            'recruiter_id'      => $this->demo->user()->id,
            'is_active'         => true,
            'company_id'        => $companyId,
        ]);

        $stages = \Systems365\Recruitment\Models\Stage::query()->orderBy('sort')->get();

        foreach (['Kwaku Ansah', 'Samuel Ofori', 'Daniel Tetteh', 'Joseph Owusu'] as $index => $name) {
            $candidate = Candidate::query()->create([
                'name'       => $name, 'email_from' => Str::slug($name, '.').'@example.com', 'phone' => sprintf('+233 26 700 %04d', $index + 1),
                'company_id' => $companyId, 'is_active' => true,
            ]);

            Applicant::query()->create([
                'candidate_id'    => $candidate->id, 'job_id' => $job->id, 'department_id' => $job->department_id,
                'stage_id'        => $stages->isEmpty() ? null : $stages[$index % $stages->count()]->id, 'recruiter_id' => $this->demo->user()->id,
                'company_id'      => $companyId, 'is_active' => true, 'date_opened' => now()->subDays(10 - $index),
                'salary_expected' => 2500 + $index * 200,
            ]);
        }

        $this->notes[] = '1 job opening, 4 applicants.';
    }

    protected function savepoint(string $label, \Closure $work): void
    {
        try {
            DB::transaction($work);
        } catch (Throwable $exception) {
            $this->notes[] = ucfirst($label).' skipped: '.Str::limit($exception->getMessage(), 160);
        }
    }
}
