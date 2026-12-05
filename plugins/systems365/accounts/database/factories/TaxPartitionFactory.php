<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Enums\DocumentType;
use Systems365\Account\Enums\RepartitionType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Tax;
use Systems365\Account\Models\TaxPartition;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

class TaxPartitionFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = TaxPartition::class;

    public function definition(): array
    {
        return [
            'account_id'         => Account::factory(),
            'tax_id'             => Tax::factory(),
            'sort'               => 0,
            'repartition_type'   => RepartitionType::BASE,
            'document_type'      => DocumentType::INVOICE,
            'use_in_tax_closing' => true,
            'factor_percent'     => 100.0,
            'creator_id'         => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function refund(): static
    {
        return $this->state(fn (array $attributes) => [
            'document_type' => DocumentType::REFUND,
        ]);
    }

    public function taxRepartition(): static
    {
        return $this->state(fn (array $attributes) => [
            'repartition_type' => RepartitionType::TAX,
        ]);
    }
}
