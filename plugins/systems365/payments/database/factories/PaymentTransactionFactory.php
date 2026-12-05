<?php

namespace Systems365\Payment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Partner\Models\Partner;
use Systems365\Payment\Models\PaymentTransaction;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Currency;

/**
 * @extends Factory<\App\Models\PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PaymentTransaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(4, 10, 5000);

        return [
            'sort'                => 0,
            'move_id'             => Move::factory(),
            'journal_id'          => Journal::factory(),
            'statement_id'        => null,
            'partner_id'          => null,
            'currency_id'         => Currency::factory(),
            'foreign_currency_id' => null,
            'creator_id'          => User::query()->value('id') ?? User::factory(),
            'account_number'      => fake()->numerify('############'),
            'partner_name'        => null,
            'transaction_type'    => fake()->randomElement(['debit', 'credit']),
            'payment_reference'   => fake()->numerify('PAY-#####'),
            'internal_index'      => fake()->numerify('###'),
            'transaction_details' => [
                'method' => 'card',
                'status' => 'completed',
            ],
            'amount'          => $amount,
            'amount_currency' => $amount,
            'amount_residual' => $amount,
            'is_reconciled'   => false,
        ];
    }

    public function withStatement(): static
    {
        return $this->state(fn (array $attributes) => [
            'statement_id' => BankStatement::factory(),
        ]);
    }

    public function withPartner(): static
    {
        return $this->state(fn (array $attributes) => [
            'partner_id'   => Partner::query()->value('id') ?? Partner::factory(),
            'partner_name' => fake()->company(),
        ]);
    }

    public function reconciled(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_reconciled'   => true,
            'amount_residual' => 0,
        ]);
    }
}
