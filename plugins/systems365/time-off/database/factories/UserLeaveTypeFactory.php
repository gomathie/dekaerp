<?php

namespace Systems365\TimeOff\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Security\Models\User;
use Systems365\TimeOff\Models\LeaveType;
use Systems365\TimeOff\Models\UserLeaveType;

/**
 * @extends Factory<UserLeaveType>
 */
class UserLeaveTypeFactory extends Factory
{
    protected $model = UserLeaveType::class;

    public function definition(): array
    {
        return [
            'user_id'        => User::query()->value('id') ?? User::factory(),
            'leave_type_id'  => LeaveType::factory(),
        ];
    }
}
