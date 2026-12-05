<?php

namespace Systems365\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\MaterialRequest;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<MaterialRequest>
 */
class MaterialRequestFactory extends Factory
{
    use HasCompanyDefault;

    protected $model = MaterialRequest::class;

    public function definition(): array
    {
        return [
            'state'        => MaterialRequestState::DRAFT,
            'needed_on'    => null,
            'note'         => null,
            'warehouse_id' => Warehouse::factory(),
            'location_id'  => Location::factory(),
        ];
    }
}
