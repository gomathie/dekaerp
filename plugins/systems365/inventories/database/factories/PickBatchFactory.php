<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Inventory\Models\PickBatch;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<PickBatch>
 */
class PickBatchFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = PickBatch::class;

    public function definition(): array
    {
        return [
            'state'        => PickBatchState::DRAFT,
            'scheduled_at' => null,
            'note'         => null,
            'warehouse_id' => Warehouse::factory(),
            'user_id'      => null,
        ];
    }
}
