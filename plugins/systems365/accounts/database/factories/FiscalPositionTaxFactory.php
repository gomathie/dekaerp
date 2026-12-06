<?php

namespace Systems365\Account\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Account\Models\FiscalPosition;
use Systems365\Account\Models\FiscalPositionTax;
use Systems365\Account\Models\Tax;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

class FiscalPositionTaxFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = FiscalPositionTax::class;

    public function definition(): array
    {
        return [
            'fiscal_position_id' => FiscalPosition::factory(),
            'tax_source_id'      => Tax::factory(),
            'tax_destination_id' => Tax::factory(),
            'creator_id'         => User::query()->value('id') ?? User::factory(),
        ];
    }

    public function mapping(int $sourceId, int $destinationId): static
    {
        return $this->state(fn () => [
            'tax_source_id'      => $sourceId,
            'tax_destination_id' => $destinationId,
        ]);
    }
}
