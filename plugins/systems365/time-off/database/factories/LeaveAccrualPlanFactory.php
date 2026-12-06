<?php

namespace Systems365\TimeOff\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\TimeOff\Enums\AccruedGainTime;
use Systems365\TimeOff\Enums\CarryoverDate;
use Systems365\TimeOff\Enums\CarryoverDay;
use Systems365\TimeOff\Enums\CarryoverMonth;
use Systems365\TimeOff\Models\LeaveAccrualPlan;
use Systems365\TimeOff\Models\LeaveType;

/**
 * @extends Factory<\App\Models\LeaveAccrualPlan>
 */
class LeaveAccrualPlanFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = LeaveAccrualPlan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'time_off_type_id'        => LeaveType::factory(),
            'carryover_day'           => CarryoverDay::DAY_1,
            'creator_id'              => User::query()->value('id') ?? User::factory(),
            'name'                    => fake()->words(3, true),
            'transition_mode'         => 'immediately',
            'accrued_gain_time'       => AccruedGainTime::START,
            'carryover_date'          => CarryoverDate::YEAR_START,
            'carryover_month'         => CarryoverMonth::JAN,
            'added_value_type'        => 'days',
            'is_active'               => true,
            'is_based_on_worked_time' => false,
        ];
    }

    public function endOfPeriod(): static
    {
        return $this->state(fn (array $attributes) => [
            'accrued_gain_time' => AccruedGainTime::END,
        ]);
    }
}
