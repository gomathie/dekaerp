<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Models\Tax;
use Systems365\Account\Models\TaxGroup;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;
use Systems365\Support\Models\Country;

class TaxFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = Tax::class;

    public function definition(): array
    {
        return [
            'sort'                             => 0,
            'tax_group_id'                     => TaxGroup::factory(),
            'cash_basis_transition_account_id' => null,
            'country_id'                       => null,
            'creator_id'                       => User::query()->value('id') ?? User::factory(),
            'type_tax_use'                     => TypeTaxUse::SALE,
            'tax_scope'                        => 'consu',
            'amount_type'                      => AmountType::PERCENT,
            'price_include_override'           => TaxIncludeOverride::DEFAULT,
            'tax_exigibility'                  => 'on_invoice',
            'name'                             => fake()->words(2, true),
            'description'                      => null,
            'invoice_label'                    => null,
            'invoice_legal_notes'              => null,
            'amount'                           => 10.0,
            'is_active'                        => true,
            'include_base_amount'              => false,
            'is_base_affected'                 => false,
            'analytic'                         => false,
        ];
    }

    public function purchase(): static
    {
        return $this->state(fn (array $attributes) => [
            'type_tax_use' => TypeTaxUse::PURCHASE,
        ]);
    }

    public function fixedAmount(): static
    {
        return $this->state(fn (array $attributes) => [
            'amount_type' => AmountType::FIXED,
            'amount'      => 5.0,
        ]);
    }

    public function withCountry(): static
    {
        return $this->state(fn (array $attributes) => [
            'country_id' => Country::factory(),
        ]);
    }
}
