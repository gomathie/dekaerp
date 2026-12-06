<?php

namespace Systems365\Attendance\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Attendance\Enums\Source;
use Systems365\Attendance\Models\Attendance;
use Systems365\Employee\Models\Employee;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Attendance::class;

    public function definition(): array
    {
        return [
            'employee_id'  => Employee::factory(),
            'check_in_at'  => now()->subHour(),
            'check_out_at' => null,
            'source_in'    => Source::Banner,
            'needs_review' => false,
            'on_leave'     => false,
            'is_corrected' => false,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (): array => [
            'check_in_at'    => now()->subHours(8),
            'check_out_at'   => now(),
            'worked_minutes' => 480,
            'source_out'     => Source::Banner,
        ]);
    }
}
