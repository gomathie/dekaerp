<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\AccountPaymentRegisterMoveLine;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PaymentRegister;

/**
 * @extends Factory<\App\Models\AccountPaymentRegisterMoveLine>
 */
class AccountPaymentRegisterMoveLineFactory extends Factory
{
    protected $model = AccountPaymentRegisterMoveLine::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_register_id' => PaymentRegister::factory(),
            'move_line_id'        => MoveLine::factory(),
        ];
    }
}
