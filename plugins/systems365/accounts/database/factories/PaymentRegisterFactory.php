<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\InstallmentMode;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\PaymentRegister;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Currency;

/**
 * @extends Factory<\App\Models\PaymentRegister>
 */
class PaymentRegisterFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PaymentRegister::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 10, 1000);

        return [
            'currency_id'                 => Currency::factory(),
            'journal_id'                  => Journal::factory(),
            'partner_bank_id'             => null,
            'custom_user_currency_id'     => null,
            'source_currency_id'          => Currency::factory(),
            'partner_id'                  => Partner::query()->value('id') ?? Partner::factory(),
            'payment_method_line_id'      => PaymentMethodLine::factory(),
            'writeoff_account_id'         => null,
            'creator_id'                  => User::query()->value('id') ?? User::factory(),
            'communication'               => null,
            'installments_mode'           => InstallmentMode::FULL,
            'payment_type'                => PaymentType::RECEIVE,
            'partner_type'                => 'customer',
            'payment_difference_handling' => 'open',
            'writeoff_label'              => null,
            'payment_date'                => fake()->date(),
            'amount'                      => $amount,
            'custom_user_amount'          => $amount,
            'source_amount'               => $amount,
            'source_amount_currency'      => $amount,
            'group_payment'               => false,
            'can_group_payments'          => false,
            'payment_token_id'            => null,
        ];
    }

    public function writeoff(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_difference_handling' => 'reconcile',
            'writeoff_account_id'         => Account::factory(),
            'writeoff_label'              => 'Write-Off',
        ]);
    }
}
