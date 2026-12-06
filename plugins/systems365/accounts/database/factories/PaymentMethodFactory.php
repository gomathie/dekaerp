<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\PaymentMethod;
use Systems365\Security\Models\User;

/**
 * @extends Factory<\App\Models\PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code'         => strtoupper(fake()->unique()->lexify('???')),
            'payment_type' => PaymentType::RECEIVE,
            'name'         => fake()->words(2, true),
            'creator_id'   => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function outbound(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_type' => PaymentType::SEND,
        ]);
    }
}
