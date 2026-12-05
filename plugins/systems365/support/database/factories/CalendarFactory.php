<?php

namespace Systems365\Support\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Calendar;

class CalendarFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Calendar::class;

    public function definition(): array
    {
        return [
            'name'                      => fake()->name,
            'timezone'                  => fake()->timezone,
            'hours_per_day'             => fake()->randomFloat(2, 0, 24),
            'is_active'                 => true,
            'two_weeks_calendar'        => false,
            'flexible_hours'            => false,
            'full_time_required_hours'  => 40,
            'creator_id'                => User::query()->value('id') ?? User::factory(),
        ];
    }
}
