<?php

namespace Webkul\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Webkul\Inventory\Enums\MaterialRequestState;
use Webkul\Inventory\Models\Location;
use Webkul\Inventory\Models\MaterialRequest;
use Webkul\Inventory\Models\Warehouse;
use Webkul\Support\Database\Factories\Concerns\HasCompanyDefault;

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
