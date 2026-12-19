<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Partner\Models\BankAccount;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Currency;

class JournalFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Journal::class;

    public function definition(): array
    {
        return [
            'default_account_id'       => Account::factory(),
            'suspense_account_id'      => null,
            'sort'                     => 0,
            'currency_id'              => Currency::factory(),
            'profit_account_id'        => null,
            'loss_account_id'          => null,
            'bank_account_id'          => null,
            'creator_id'               => User::query()->value('id') ?? User::factory(),
            // UF-044n: the edit form's colour picker refuses anything but
            // #rrggbb; a number here made factory journals uneditable.
            'color'                    => fake()->hexColor(),
            'access_token'             => null,
            'code'                     => strtoupper(fake()->unique()->lexify('??')),
            'type'                     => JournalType::GENERAL,
            'invoice_reference_type'   => 'invoice',
            'invoice_reference_model'  => 'invoice_number',
            'bank_statements_source'   => 'undefined',
            'name'                     => fake()->words(2, true),
            'order_override_regex'     => null,
            'auto_check_on_post'       => false,
            'restrict_mode_hash_table' => false,
            'refund_order'             => false,
            'payment_order'            => false,
            'show_on_dashboard'        => true,
        ];
    }

    public function sale(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => JournalType::SALE,
        ]);
    }

    public function purchase(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => JournalType::PURCHASE,
        ]);
    }

    public function bank(): static
    {
        return $this->state(fn (array $attributes) => [
            'type'            => JournalType::BANK,
            'bank_account_id' => BankAccount::factory(),
        ]);
    }
}
