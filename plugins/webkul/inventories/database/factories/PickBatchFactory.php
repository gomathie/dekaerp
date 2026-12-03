<?php

namespace Webkul\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Inventory\Enums\PickBatchState;
use Webkul\Inventory\Models\PickBatch;
use Webkul\Inventory\Models\Warehouse;
use Webkul\Support\Database\Factories\Concerns\HasCompanyDefault;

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
